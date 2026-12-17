<?php

/**
 * @package     com_coursemanager
 * @copyright   (C) 2026 CourseManager Contributors
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace CourseManager\Component\CourseManager\Site\Helper;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

use CourseManager\Component\CourseManager\Administrator\Helper\Format;
use Joomla\CMS\Component\ComponentHelper;
use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Layout\FileLayout;
use Joomla\CMS\Router\Route;
use Joomla\CMS\Uri\Uri;

/**
 * Renders date list plus booking dialog. Shared by menu item, module and content plugin,
 * so every embedding uses the same model and markup and can appear several times per page.
 */
final class DateListRenderer
{
    private static int $instance = 0;

    /**
     * @param array{course_ids?: list<int>, limit?: int, search?: string, search_box?: bool, embed?: bool, book_label?: string, waitlist_label?: string} $options
     */
    public static function render(array $options = []): string
    {
        self::loadLanguage();

        $app = Factory::getApplication();

        /** @var \CourseManager\Component\CourseManager\Site\Model\DatesModel $model */
        $model = $app->bootComponent('com_coursemanager')->getMVCFactory()->createModel('Dates', 'Site', ['ignore_request' => true]);
        $items = $model->getDates($options['course_ids'] ?? [], (int) ($options['limit'] ?? 0));

        // Shown inside the article itself (shortcode or module): no link to the page you are on.
        $input = $app->getInput();

        if ($input->getCmd('option') === 'com_content' && $input->getCmd('view') === 'article') {
            foreach ($items as $item) {
                if ((int) $item->article_id === $input->getInt('id')) {
                    $item->article_url = '';
                }
            }
        }

        $wa = $app->getDocument()->getWebAssetManager();
        $wa->getRegistry()->addExtensionRegistryFile('com_coursemanager');
        $wa->useStyle('com_coursemanager.datelist')->useScript('com_coursemanager.datelist');

        $params      = ComponentHelper::getParams('com_coursemanager');
        $privacyItem = (int) $params->get('privacy_menuitem', 0);
        $termsItem   = (int) $params->get('terms_menuitem', 0);

        $dialogColor = (string) $params->get('dialog_color', '');

        $instanceId = 'cm-datelist-' . ++self::$instance;

        // Booking form per instance (forms/public_booking.xml); field ids carry the instance id, so several lists
        // on one page do not produce duplicate ids.
        /** @var \CourseManager\Component\CourseManager\Site\Model\BookingModel $bookingModel */
        $bookingModel = $app->bootComponent('com_coursemanager')->getMVCFactory()->createModel('Booking', 'Site', ['ignore_request' => true]);
        $form         = $bookingModel->getForm();

        if ($form) {
            foreach (['date_id', 'name', 'email', 'phone', 'privacy', 'terms', 'photo_consent', 'captcha'] as $field) {
                $form->setFieldAttribute($field, 'id', $instanceId . '-' . $field);
            }
        }

        $data = [
            'id'           => $instanceId,
            'form'         => $form,
            'items'        => $items,
            'search'       => trim((string) ($options['search'] ?? '')),
            'searchBox'    => (bool) ($options['search_box'] ?? true),
            'embed'        => !empty($options['embed']),
            'bookLabel'    => trim((string) ($options['book_label'] ?? '')) ?: Text::_('COM_COURSEMANAGER_BOOK'),
            'waitlistLabel' => trim((string) ($options['waitlist_label'] ?? '')) ?: Text::_('COM_COURSEMANAGER_WAITLIST'),
            'privacyUrl'   => $privacyItem > 0 ? Route::_('index.php?Itemid=' . $privacyItem) : '',
            'termsUrl'     => $termsItem > 0 ? Route::_('index.php?Itemid=' . $termsItem) : '',
            'photoConsent' => (bool) $params->get('photo_consent', 0),
            'photoText'    => trim((string) $params->get('photo_consent_text', '')),
            // White text sits on this colour; anything but #rrggbb falls back to the default.
            'dialogColor'  => preg_match('/^#[0-9a-f]{6}$/i', $dialogColor) ? $dialogColor : '#3c4b1e',
            'action'       => Route::_('index.php?option=com_coursemanager&task=booking.submit'),
            'return'       => base64_encode(Uri::getInstance()->toString()),
            'itemId'       => (int) $app->getInput()->getInt('Itemid', 0),
        ];

        $layout = new FileLayout('datelist', JPATH_SITE . '/components/com_coursemanager/layouts', ['component' => 'com_coursemanager']);

        return $layout->render($data);
    }

    /**
     * Site texts plus the shared texts of the backend file (status labels, validation messages).
     */
    public static function loadLanguage(): void
    {
        $language = Factory::getApplication()->getLanguage();
        $language->load('com_coursemanager', JPATH_ADMINISTRATOR . '/components/com_coursemanager')
            || $language->load('com_coursemanager', JPATH_ADMINISTRATOR);
        $language->load('com_coursemanager', JPATH_SITE . '/components/com_coursemanager', null, true)
            || $language->load('com_coursemanager', JPATH_SITE, null, true);
    }

    /**
     * "unbegrenzt" or "3/10 frei".
     */
    public static function slotsText(object $date): string
    {
        if ($date->max_participants === null) {
            return Text::_('COM_COURSEMANAGER_SLOTS_UNLIMITED');
        }

        return Text::sprintf('COM_COURSEMANAGER_SLOTS_FREE', $date->available_slots, $date->max_participants);
    }

    /**
     * State of one row after a booking, for the script.
     *
     * @return array{id: int, slots: string, waitlist: bool}
     */
    public static function rowState(object $date): array
    {
        return ['id' => (int) $date->id, 'slots' => self::slotsText($date), 'waitlist' => (bool) $date->waitlist_only];
    }

    /**
     * Date column text: start (and end) of a single date, the period of a series.
     */
    public static function whenText(object $date): string
    {
        return !empty($date->series) ? $date->series->period : Format::dateRange($date->start_at, $date->end_at);
    }

    /**
     * Lower-case text the live search runs over.
     */
    public static function searchText(object $date): string
    {
        return mb_strtolower(implode(' ', [
            $date->course_title,
            !empty($date->series) ? Text::_('COM_COURSEMANAGER_SERIES') . ' ' . $date->series->pattern . ' ' . $date->series->period : '',
            $date->description_text,
            Format::dateTime($date->start_at),
            Format::dateTime($date->end_at),
            (string) $date->location,
            self::slotsText($date),
            Format::price($date->price),
        ]));
    }
}
