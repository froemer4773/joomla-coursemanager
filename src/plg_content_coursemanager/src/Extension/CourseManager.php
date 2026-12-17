<?php

/**
 * @package     plg_content_coursemanager
 * @copyright   (C) 2026 CourseManager Contributors
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace CourseManager\Plugin\Content\CourseManager\Extension;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

use CourseManager\Component\CourseManager\Site\Helper\DateListRenderer;
use Joomla\CMS\Component\ComponentHelper;
use Joomla\CMS\Event\Content\ContentPrepareEvent;
use Joomla\CMS\Plugin\CMSPlugin;
use Joomla\Event\SubscriberInterface;

/**
 * Shortcode for the date list with booking in articles, e.g.
 * {coursemanager search="Yoga" courses="3,5" limit="4" book="Anmelden" waitlist="Vormerken" embed="1" searchbox="0"}
 * No own booking logic: the list comes from the component (DateListRenderer).
 */
final class CourseManager extends CMSPlugin implements SubscriberInterface
{
    private const TAG = 'coursemanager';

    public static function getSubscribedEvents(): array
    {
        return ['onContentPrepare' => 'onContentPrepare'];
    }

    public function onContentPrepare(ContentPrepareEvent $event): void
    {
        $item = $event->getItem();

        if (!\is_object($item) || !isset($item->text) || !\is_string($item->text) || !str_contains($item->text, '{')) {
            return;
        }

        $tags    = array_filter([self::TAG, strtolower(trim((string) $this->params->get('alias', '')))]);
        $names   = implode('|', array_map(static fn (string $tag): string => preg_quote($tag, '/'), array_unique($tags)));
        $pattern = '/(<p[^>]*>\s*)?\{(?:' . $names . ')(\s[^}]*)?\}(\s*<\/p>)?/i';

        if (!preg_match($pattern, $item->text)) {
            return;
        }

        $app = $this->getApplication();

        // Search index, API, backend and a disabled component: remove the shortcode, show nothing.
        $render = $app->isClient('site')
            && $event->getContext() !== 'com_finder.indexer'
            && ComponentHelper::isEnabled('com_coursemanager');

        if ($render) {
            $app->bootComponent('com_coursemanager');
        }

        $item->text = preg_replace_callback(
            $pattern,
            function (array $match) use ($render): string {
                $html = $render ? DateListRenderer::render($this->options($match[2] ?? '')) : '';

                // A wrapping paragraph is dropped (a <div> must not be inside <p>); one-sided tags are kept.
                $open  = $match[1] ?? '';
                $close = $match[3] ?? '';

                if ($open !== '' && $close !== '') {
                    return $html;
                }

                return $open . $html . $close;
            },
            $item->text
        );
    }

    /**
     * Attributes of the shortcode: key="value", key='value' or key=value. Editors often store
     * quotes as entities, therefore the string is decoded first.
     *
     * @return array{course_ids: list<int>, limit: int, search: string, search_box: bool, embed: bool, book_label: string, waitlist_label: string}
     */
    private function options(string $attributes): array
    {
        $attributes = html_entity_decode(strip_tags($attributes), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $values     = [];

        preg_match_all('/([a-z_]+)\s*=\s*(?:"([^"]*)"|\'([^\']*)\'|([^\s"\']+))/iu', $attributes, $matches, PREG_SET_ORDER);

        foreach ($matches as $match) {
            $values[strtolower($match[1])] = trim($match[2] !== '' ? $match[2] : (($match[3] ?? '') !== '' ? $match[3] : ($match[4] ?? '')));
        }

        $courses = array_values(array_filter(array_map('intval', preg_split('/[\s,;]+/', $values['courses'] ?? $values['course'] ?? '') ?: [])));

        return [
            'course_ids'     => $courses,
            'limit'          => max(0, (int) ($values['limit'] ?? 0)),
            'search'         => (string) ($values['search'] ?? ''),
            'search_box'     => !\in_array(strtolower($values['searchbox'] ?? ''), ['0', 'no', 'false', 'nein', 'off', 'aus'], true),
            'embed'          => \in_array(strtolower($values['embed'] ?? ''), ['1', 'yes', 'true', 'ja'], true),
            'book_label'     => (string) ($values['book'] ?? ''),
            'waitlist_label' => (string) ($values['waitlist'] ?? ''),
        ];
    }
}
