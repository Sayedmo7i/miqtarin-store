@php
    $dbPusherRaw = app(\App\Services\SettingService::class)->getSettings('pusher_settings', true);
    $dbPusher = is_string($dbPusherRaw) ? json_decode($dbPusherRaw, true) : (is_array($dbPusherRaw) ? $dbPusherRaw : null);
    $pusherConfig = config('chatify.pusher', []);
    if (is_array($dbPusher)) {
        $dbKey = trim((string) ($dbPusher['pusher_app_key'] ?? ''));
        $pusherConfig['key'] = $dbKey;
        if (!empty($dbPusher['pusher_app_cluster'])) {
            $pusherConfig['options']['cluster'] = $dbPusher['pusher_app_cluster'];
        }
        if (!empty($dbPusher['pusher_port'])) {
            $pusherConfig['options']['port'] = $dbPusher['pusher_port'];
        }
        if (!empty($dbPusher['pusher_scheme'])) {
            $pusherConfig['options']['scheme'] = $dbPusher['pusher_scheme'];
            $pusherConfig['options']['useTLS'] = $dbPusher['pusher_scheme'] === 'https';
        }
    }
    $pusherKey = trim((string) ($pusherConfig['key'] ?? ''));
@endphp
@if ($pusherKey !== '')
<script src="https://js.pusher.com/7.2.0/pusher.min.js"></script>
@endif
<script src="https://cdn.jsdelivr.net/npm/@joeattardi/emoji-button@3.0.3/dist/index.min.js"></script>
<script >
    // Gloabl Chatify variables from PHP to JS
    window.chatify = {
        name: "{{ config('chatify.name') }}",
        sounds: {!! json_encode(config('chatify.sounds')) !!},
        allowedImages: {!! json_encode(config('chatify.attachments.allowed_images')) !!},
        allowedFiles: {!! json_encode(config('chatify.attachments.allowed_files')) !!},
        maxUploadSize: {{ Chatify::getMaxUploadSize() }},
        pusher: {!! json_encode($pusherConfig) !!},
        pusherAuthEndpoint: '{{route("pusher.auth")}}'
    };
    window.chatify.allAllowedExtensions = chatify.allowedImages.concat(chatify.allowedFiles);
</script>
<script src="{{ asset('js/chatify/utils.js') }}"></script>
<script src="{{ asset('js/chatify/code.js') }}"></script>
