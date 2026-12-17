{!! $firstname ? __('Bonjour :name,', ['name' => $firstname]) : __('Bonjour,') !!}

{!! $body !!}
@if ($url)

@lang('Page concernée :')

{!! $url !!}
@endif

@lang('Vous pouvez choisir les notifications reçues par courriel dans « Mon compte » de votre espace.')

--
@lang('La rédaction de Tɩ́ɩ́ŋá')
