<?php
declare(strict_types=1);

function savedLessons(): array
{
    return db()->query('SELECT * FROM course_lessons ORDER BY created_at, lesson_id')->fetchAll(PDO::FETCH_ASSOC | PDO::FETCH_UNIQUE);
}

function studentCatalog(): array
{
    $catalog = require __DIR__ . '/catalog.php';
    try {
        $saved = savedLessons();
    } catch (Throwable $error) {
        failUnavailable($error);
    }

    foreach ($saved as $id => $lesson) {
        $original = isset($catalog['lessons'][$id]);
        if (!$lesson['published']) {
            if ($original) {
                unset($catalog['lessons'][$id]);
                foreach ($catalog['tracks'] as &$track) {
                    foreach ($track['modules'] as &$ids) {
                        $ids = array_values(array_diff($ids, [$id]));
                    }
                    unset($ids);
                }
                unset($track);
            }
            continue;
        }
        if (!$original) {
            if (!isset($catalog['tracks'][$lesson['track_id']]['modules'][$lesson['module_name']])) {
                continue;
            }
            $catalog['tracks'][$lesson['track_id']]['modules'][$lesson['module_name']][] = $id;
        }
        $catalog['lessons'][$id] = $lesson;
    }
    return $catalog;
}

function youtubeIdFromInput(string $input): ?string
{
    if (preg_match('/\A[A-Za-z0-9_-]{11}\z/', $input) === 1) {
        return $input;
    }
    $url = parse_url($input);
    if (!is_array($url) || !in_array($url['scheme'] ?? '', ['https', 'http'], true)
        || isset($url['user']) || isset($url['pass']) || !isset($url['host'])) {
        return null;
    }
    $host = strtolower($url['host']);
    $path = $url['path'] ?? '';
    if ($host === 'youtu.be') {
        $id = ltrim($path, '/');
    } elseif (in_array($host, ['youtube.com', 'www.youtube.com', 'm.youtube.com', 'www.youtube-nocookie.com'], true)) {
        if ($path === '/watch') {
            parse_str($url['query'] ?? '', $query);
            $id = $query['v'] ?? '';
        } else {
            $id = preg_match('~\A/(?:embed|shorts)/([A-Za-z0-9_-]{11})/?\z~', $path, $matches) ? $matches[1] : '';
        }
    } else {
        return null;
    }
    return is_string($id) && preg_match('/\A[A-Za-z0-9_-]{11}\z/', $id) === 1 ? $id : null;
}
