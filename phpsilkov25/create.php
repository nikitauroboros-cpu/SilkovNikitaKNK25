<?php
http_response_code(410);
header('Content-Type: text/plain; charset=UTF-8');
echo 'ЛР14: запустіть сервер з коренем public/: php -S localhost:8000 -t public';
