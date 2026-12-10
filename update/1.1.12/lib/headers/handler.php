<?php
namespace Awz\Seo\Headers;

use Bitrix\Main\Application;
use Bitrix\Main\Config\Option;
use Bitrix\Main\HttpRequest;

/**
 * Работа с HTTP-заголовками на событии main::OnBeforeEndBufferContent.
 * 1) удаление заголовков (только PHP-заголовки: header_remove работает
 *    только для заголовков, отправленных через header(); nginx-заголовки
 *    (fastcgi_pass_header, add_header и т.п.) модулем не удаляются)
 * 2) добавление своих заголовков по маске (регулярке) URL страницы
 * Настройки хранятся per-site (многосайтовость)
 */
class Handler
{
    public const MODULE_ID = 'awz.seo';

    /** список заголовков для удаления через запятую */
    public const OPT_REMOVE = 'HEADERS_REMOVE';
    /** список правил добавления заголовков: serialize([['MASK'=>..,'NAME'=>..,'VALUE'=>..], ...]) */
    public const OPT_CUSTOM = 'HEADERS_CUSTOM';
    /** максимум правил добавления заголовков */
    public const REGEX_MAX_RULES = 100;

    public static function OnBeforeEndBufferContent(): void
    {
        $request = Application::getInstance()->getContext()->getRequest();
        if (!($request instanceof HttpRequest))
            return;
        if ($request->isAdminSection())
            return;

        $siteId = defined('SITE_ID') ? SITE_ID : '';
        if ($siteId === '')
            return;

        if (headers_sent())
            return;

        //1) удаление заголовков
        $remove = (string)Option::get(self::MODULE_ID, self::OPT_REMOVE, '', $siteId);
        if ($remove !== '') {
            foreach (explode(',', $remove) as $name) {
                $name = trim((string)$name);
                if ($name === '')
                    continue;
                header_remove($name);
            }
        }

        //2) добавление своих заголовков по маске URL
        $rules = self::getCustomHeaders($siteId);
        if (empty($rules))
            return;

        $uri = $request->getRequestUri();
        foreach ($rules as $rule) {
            $mask = (string)($rule['MASK'] ?? '');
            $name = (string)($rule['NAME'] ?? '');
            $value = (string)($rule['VALUE'] ?? '');
            if ($mask === '' || $name === '')
                continue;
            $matched = false;
            //если маска содержит разделители регулярки - используем как есть, иначе обрамляем в #
            if (preg_match('#^(\S)\S*\1[a-z]*$#i', $mask)) {
                $matched = @preg_match($mask, $uri) === 1;
            } else {
                $matched = @preg_match('#'.$mask.'#', $uri) === 1;
            }
            if (!$matched)
                continue;
            header($name.': '.$value, false);
        }
    }

    /**
     * Правила добавления заголовков для сайта
     * @return array [['MASK'=>..,'NAME'=>..,'VALUE'=>..], ...]
     */
    public static function getCustomHeaders(string $siteId): array
    {
        $data = unserialize(
            (string)Option::get(self::MODULE_ID, self::OPT_CUSTOM, '', $siteId),
            ['allowed_classes' => false]
        );
        if (!is_array($data))
            return [];
        return $data;
    }
}
