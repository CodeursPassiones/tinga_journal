<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\EventRequest;
use App\Models\Event;
use App\Models\EventAttachment;
use App\Support\EventPresenter;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class EventAdminController extends Controller
{
    public function index()
    {
        $events = Event::orderByDesc('starts_at')->paginate(15);

        return view('v2.pages.admin.events.index', compact('events'));
    }

    public function create()
    {
        return view('v2.pages.admin.events.form', ['event' => new Event(['status' => Event::STATUS_DRAFT])]);
    }

    public function store(EventRequest $request)
    {
        $event = DB::transaction(function () use ($request) {
            $event = Event::create($this->attributes($request) + ['slug' => $this->uniqueSlug($request->input('title'))]);
            $this->saveImage($request, $event);
            $this->syncSpeakers($request, $event);
            $this->syncAttachments($request, $event);

            return $event;
        });

        return redirect()->route('admin.events.edit', $event)->with('status', 'Événement créé.');
    }

    public function edit(Event $event)
    {
        $event->load(['speakers', 'attachments']);

        return view('v2.pages.admin.events.form', compact('event'));
    }

    public function update(EventRequest $request, Event $event)
    {
        DB::transaction(function () use ($request, $event) {
            $event->update($this->attributes($request));
            $this->saveImage($request, $event);
            $this->syncSpeakers($request, $event);
            $this->syncAttachments($request, $event);
        });

        return redirect()->route('admin.events.edit', $event)->with('status', 'Événement enregistré.');
    }

    public function destroy(Event $event)
    {
        $paths = $event->attachments()->pluck('path')->all();
        if ($event->image_path) {
            $paths[] = $event->image_path;
        }

        DB::transaction(function () use ($event) {
            $event->speakers()->delete();
            $event->attachments()->delete();
            $event->delete();
        });
        Storage::disk('public')->delete($paths);

        return redirect()->route('admin.events.index')->with('status', 'Événement supprimé.');
    }

    private function attributes(EventRequest $request): array
    {
        $start = Carbon::parse($request->input('starts_at'))->startOfDay();
        // La fin est toujours enregistrée (fin de journée) : l'événement reste « à venir » toute sa dernière journée.
        $end = Carbon::parse($request->input('ends_at') ?: $request->input('starts_at'))->endOfDay();

        return array_merge(
            $request->safe()->only(['title', 'type', 'description', 'publication_note', 'image_credit', 'schedule', 'location', 'entry', 'contact', 'registration_url', 'status']),
            ['starts_at' => $start, 'ends_at' => $end]
        );
    }

    private function uniqueSlug(string $title): string
    {
        $base = Str::slug($title) ?: 'evenement';
        $slug = $base;
        for ($i = 2; Event::where('slug', $slug)->exists(); $i++) {
            $slug = $base.'-'.$i;
        }

        return $slug;
    }

    private function saveImage(EventRequest $request, Event $event): void
    {
        $remove = $request->boolean('remove_image');
        if (! $request->hasFile('image') && ! ($remove && $event->image_path)) {
            return;
        }
        $old = $event->image_path;
        $path = $request->hasFile('image') ? $request->file('image')->store('events/images', 'public') : null;
        $event->update(['image_path' => $path]);
        if ($old) {
            Storage::disk('public')->delete($old);
        }
    }

    private function syncSpeakers(EventRequest $request, Event $event): void
    {
        $event->speakers()->delete();
        $position = 0;
        foreach ((array) $request->input('speakers', []) as $row) {
            $name = trim((string) ($row['name'] ?? ''));
            if ($name === '') {
                continue;
            }
            $event->speakers()->create([
                'name' => $name,
                'institution' => ($row['institution'] ?? null) ?: null,
                'role' => ($row['role'] ?? null) ?: null,
                'position' => $position++,
            ]);
        }
    }

    private function syncAttachments(EventRequest $request, Event $event): void
    {
        $existing = $event->attachments()->get()->keyBy('id');
        $kept = [];
        $position = 0;

        foreach (array_keys((array) $request->input('attachments', [])) as $key) {
            $row = (array) $request->input("attachments.$key", []);
            $label = trim((string) ($row['label'] ?? ''));
            $file = $request->file("attachments.$key.file");
            /** @var EventAttachment|null $attachment */
            $attachment = ! empty($row['id']) ? $existing->get((int) $row['id']) : null;

            if ($label === '' && ! $file) {
                continue;
            }

            if ($attachment) {
                $data = ['label' => $label, 'position' => $position++];
                if ($file) {
                    $old = $attachment->path;
                    $data += ['path' => $file->store('events/attachments', 'public'), 'size' => $file->getSize()];
                    Storage::disk('public')->delete($old);
                }
                $attachment->update($data);
                $kept[] = $attachment->id;
            } elseif ($file) {
                $kept[] = $event->attachments()->create([
                    'label' => $label,
                    'path' => $file->store('events/attachments', 'public'),
                    'size' => $file->getSize(),
                    'position' => $position++,
                ])->id;
            }
        }

        foreach ($existing as $id => $attachment) {
            if (! in_array($id, $kept, true)) {
                Storage::disk('public')->delete($attachment->path);
                $attachment->delete();
            }
        }
    }
}
