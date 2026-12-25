
<!<?php
$playerBase = 'https://streamprivcr.xyz/live1.php';
$stream = $_GET['stream'] ?? '';

if (!is_string($stream)  !preg_match('/\A[a-zA-Z0-9_-]+\z/', $stream)) {
    http_response_code(400);
    exit('Canal inválido.');
}

$playerUrl = $playerBase . '?stream=' . rawurlencode($stream);
$urlLength = strlen($playerUrl);
$key = random_bytes(32);
$keyLength = strlen($key);
$repeatedKey = str_repeat($key, intdiv($urlLength + $keyLength - 1, $keyLength));
$maskedUrl = $playerUrl ^ substr($repeatedKey, 0, $urlLength);

$chunkSize = 12;
$parts = [];

foreach (str_split($maskedUrl, $chunkSize) as $index => $chunk) {
    $parts[] = [$index * $chunkSize, strrev(base64_encode($chunk))];
}

shuffle($parts);
?>
<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title></title>
    <style>
        html, body {
            margin: 0;
            height: 100%;
            background: #000;
        }

        iframe {
            display: block;
            width: 100%;
            height: 100%;
            border: 0;
        }
    </style>
</head>
<body>
    <iframe
        id="player"
        title="Reproductor en vivo"
        allow="autoplay; fullscreen; picture-in-picture"
        allowfullscreen
    ></iframe>

    <script>
        (() => {
            const player = document.getElementById('player');
            const target = 'https://streamxhd.sbs/';
            let leaving = false;

            function redirect() {
                if (leaving) return;

                leaving = true;
                player.remove();
                window.location.replace(target);
            }

            function hasDockedPanel() {
                if (window.self !== window.top) {
                    return false;
                }

                if (!window.matchMedia('(pointer: fine)').matches  document.fullscreenElement) {
                    return false;
                }

                return window.outerWidth - window.innerWidth > 240
                     window.outerHeight - window.innerHeight > 240;
            }

            window.addEventListener('contextmenu', (event) => {
                event.preventDefault();
                redirect();
            }, true);

            window.addEventListener('keydown', (event) => {
                const key = event.key.toLowerCase();
                const control = event.ctrlKey  event.metaKey;
                const inspector = control && (event.shiftKey  event.altKey)
                    && ['i', 'j', 'c'].includes(key);

                if (key === 'f12'  (control && key === 'u') || inspector) {
                    event.preventDefault();
                    redirect();
                }
            }, true);

            window.addEventListener('resize', () => {
                if (hasDockedPanel()) redirect();
            });

            if (hasDockedPanel()) {
                redirect();
                return;
            }

            const parts = <?= json_encode($parts) ?>;
            const key = atob(<?= json_encode(base64_encode($key)) ?>);
            const bytes = new Uint8Array(<?= $urlLength ?>);

            for (const [offset, encoded] of parts) {
                const chunk = atob(encoded.split('').reverse().join(''));

                for (let i = 0; i < chunk.length; i++) {
                    bytes[offset + i] = chunk.charCodeAt(i)
                        ^ key.charCodeAt((offset + i) % key.length);
                }
            }

            player.src = new TextDecoder().decode(bytes);
        })();
    </script>
</body>
</html>
