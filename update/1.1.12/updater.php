<?php
/**
 * @var CUpdater $updater
 */
$moduleId = 'awz.seo';
if(\Bitrix\Main\ModuleManager::isModuleInstalled($moduleId)){
    if (is_dir(__DIR__ . '/install/js'))
    {
        $updater->CopyFiles("install/js", "bitrix/js/".$moduleId);
    }
    if (is_dir(__DIR__ . '/install/css'))
    {
        $updater->CopyFiles("install/css", "bitrix/css/".$moduleId);
    }
    if (is_dir(__DIR__ . '/install/admin'))
    {
        $updater->CopyFiles("install/admin", "bitrix/admin");
    }
    // регистрация события заголовков для уже установленных модулей
    \Bitrix\Main\EventManager::getInstance()->registerEventHandlerCompatible(
        'main', 'OnBeforeEndBufferContent',
        $moduleId, '\\Awz\\Seo\\Headers\\Handler', 'OnBeforeEndBufferContent'
    );
}
