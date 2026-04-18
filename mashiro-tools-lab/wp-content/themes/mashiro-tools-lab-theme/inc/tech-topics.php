<?php
if (!defined('ABSPATH')) {
    exit;
}

function mtl_extract_ogp_value($html, $property)
{
    $pattern = '/<meta[^>]+property=["\']' . preg_quote($property, '/') . '["\'][^>]+content=["\']([^"\']+)["\']/i';
    if (preg_match($pattern, $html, $matches)) {
        return html_entity_decode(trim($matches[1]), ENT_QUOTES | ENT_HTML5, 'UTF-8');
    }
    return '';
}

function mtl_get_ogp_data($url)
{
    $cache_key = 'mtl_ogp_' . md5($url);
    $cached = get_transient($cache_key);
    if (is_array($cached)) {
        return $cached;
    }

    $response = wp_remote_get($url, [
        'timeout' => 5,
        'redirection' => 5,
        'user-agent' => 'MashiroToolsLabBot/1.0 (+WordPress)',
    ]);
    if (is_wp_error($response)) {
        return ['title' => '', 'image' => ''];
    }

    $body = wp_remote_retrieve_body($response);
    if (!is_string($body) || $body === '') {
        return ['title' => '', 'image' => ''];
    }

    $title = mtl_extract_ogp_value($body, 'og:title');
    $image = mtl_extract_ogp_value($body, 'og:image');
    $data = [
        'title' => wp_strip_all_tags($title),
        'image' => esc_url_raw($image),
    ];
    set_transient($cache_key, $data, 12 * HOUR_IN_SECONDS);
    return $data;
}

function mtl_fetch_tech_topics($limit = 9)
{
    $cache_key = 'mtl_tech_topics_v11';
    $store_cap = 18;
    $cached = get_transient($cache_key);
    if (is_array($cached)) {
        return array_slice($cached, 0, min($limit, count($cached)));
    }

    require_once ABSPATH . WPINC . '/feed.php';

    $sources = [
        ['name' => '窓の杜', 'url' => 'https://forest.watch.impress.co.jp/data/rss/1.0/wf/feed.rdf'],
        ['name' => 'GIGAZINE', 'url' => 'https://gigazine.net/news/rss_2.0/'],
        ['name' => 'ITmedia NEWS', 'url' => 'https://rss.itmedia.co.jp/rss/2.0/news_bursts.xml'],
        ['name' => 'CodeZine', 'url' => 'https://codezine.jp/rss/new/20/index.xml'],
        ['name' => 'ZDNET Japan', 'url' => 'https://japan.zdnet.com/rss/index.rdf'],
        ['name' => 'INTERNET Watch', 'url' => 'https://internet.watch.impress.co.jp/data/rss/1.0/iw/feed.rdf'],
    ];

    $items = [];
    foreach ($sources as $source) {
        $feed = fetch_feed($source['url']);
        if (is_wp_error($feed)) {
            continue;
        }

        $max_items = $feed->get_item_quantity(12);
        $rss_items = $feed->get_items(0, $max_items);
        foreach ($rss_items as $rss_item) {
            $timestamp = $rss_item->get_date('U');
            if (!$timestamp) {
                $timestamp = time();
            }

            $thumbnail = '';
            $enclosure = $rss_item->get_enclosure();
            if ($enclosure && method_exists($enclosure, 'get_link')) {
                $candidate = (string) $enclosure->get_link();
                if ($candidate && preg_match('/\.(jpe?g|png|webp|gif)(\?.*)?$/i', $candidate)) {
                    $thumbnail = esc_url_raw($candidate);
                }
            }

            if ($thumbnail === '') {
                $description = (string) $rss_item->get_description();
                if (preg_match('/<img[^>]+src=["\']([^"\']+)["\']/i', $description, $match)) {
                    $thumbnail = esc_url_raw($match[1]);
                }
            }

            $title = wp_strip_all_tags($rss_item->get_title());
            $link = $rss_item->get_permalink();
            if (empty($link)) {
                continue;
            }
            if ($thumbnail === '' || $title === '') {
                $ogp = mtl_get_ogp_data($link);
                if ($thumbnail === '' && !empty($ogp['image'])) {
                    $thumbnail = $ogp['image'];
                }
                if ($title === '' && !empty($ogp['title'])) {
                    $title = $ogp['title'];
                }
            }

            $items[] = [
                'title' => $title,
                'link' => $link,
                'source' => $source['name'],
                'date' => (int) $timestamp,
                'thumbnail' => $thumbnail,
            ];
        }
    }

    usort($items, function ($a, $b) {
        $a_has_image = !empty($a['thumbnail']) ? 1 : 0;
        $b_has_image = !empty($b['thumbnail']) ? 1 : 0;
        if ($a_has_image !== $b_has_image) {
            return $b_has_image <=> $a_has_image;
        }
        return $b['date'] <=> $a['date'];
    });

    $items = array_slice($items, 0, $store_cap);
    set_transient($cache_key, $items, HOUR_IN_SECONDS);

    return array_slice($items, 0, $limit);
}
