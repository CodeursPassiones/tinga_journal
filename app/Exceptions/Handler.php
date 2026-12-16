<?php

namespace App\Exceptions;

use App\Support\Design;
use Illuminate\Foundation\Exceptions\Handler as ExceptionHandler;
use Illuminate\Support\ViewErrorBag;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Throwable;

class Handler extends ExceptionHandler
{
    /**
     * The list of the inputs that are never flashed to the session on validation exceptions.
     *
     * @var array<int, string>
     */
    protected $dontFlash = [
        'current_password',
        'password',
        'password_confirmation',
    ];

    /**
     * Register the exception handling callbacks for the application.
     */
    public function register(): void
    {
        $this->reportable(function (Throwable $e) {
            //
        });
    }

    /**
     * Pages d'erreur HTTP : avec le design v2 actif et si la vue v2.errors.{code}
     * existe, c'est elle qui est rendue ; sinon (ou en cas de problème) on garde
     * le comportement d'origine (resources/views/errors/{code}.blade.php).
     */
    protected function renderHttpException(HttpExceptionInterface $e)
    {
        $view = 'v2.errors.'.$e->getStatusCode();

        // 419 (session expirée) : après reconnexion, on revient à la page d'où venait la requête.
        if ($e->getStatusCode() === 419 && Design::enabled()) {
            $previous = url()->previous();
            if (str_starts_with($previous, url('/').'/') && ! str_contains($previous, '/login')) {
                try {
                    session()->put('url.intended', $previous);
                } catch (Throwable $t) {
                    $this->report($t);
                }
            }
        }

        try {
            if (Design::enabled() && view()->exists($view)) {
                return response()->view($view, [
                    'errors' => new ViewErrorBag,
                    'exception' => $e,
                ], $e->getStatusCode(), $e->getHeaders());
            }
        } catch (Throwable $t) {
            config('app.debug') && throw $t;

            $this->report($t);
        }

        return parent::renderHttpException($e);
    }
}
