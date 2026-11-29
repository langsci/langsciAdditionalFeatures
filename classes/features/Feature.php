<?php

/**
 * @file plugins/generic/langsciAdditionalFeatures/classes/features/Feature.php
 *
 * Copyright (c) 2026 Language Science Press
 * Distributed under the GNU GPL v3. For full terms see the file docs/COPYING.
 *
 * @class Feature
 *
 * @brief Base class for a feature of the langsciAdditionalFeatures plugin.
 */

namespace APP\plugins\generic\langsciAdditionalFeatures\classes\features;

use APP\plugins\generic\langsciAdditionalFeatures\LangsciAdditionalFeaturesPlugin;
use PKP\components\forms\FieldOptions;
use PKP\components\forms\FormComponent;
use PKP\scheduledTask\PKPScheduler;

abstract class Feature
{
    public function __construct(protected LangsciAdditionalFeaturesPlugin $plugin)
    {
    }

    public function getPlugin(): LangsciAdditionalFeaturesPlugin
    {
        return $this->plugin;
    }

    /** Unique id, stored in the press setting of enabled features. */
    abstract public function getId(): string;

    /** Locale key of the label shown in the settings form. */
    abstract public function getLabelKey(): string;

    /** Register all hooks of this feature. Only called if the feature is enabled. */
    abstract public function register(): void;

    /** Scalar field used by the UI to enable this feature. */
    public function getEnableFieldName(): string
    {
        return 'langsciEnable' . ucfirst($this->getId());
    }

    /** Locale key for the concise feature name. */
    public function getNameKey(): string
    {
        return str_replace('.settingsLabel', '.name', $this->getLabelKey());
    }

    /** Add the scalar feature enable control to the settings form. */
    public function addEnableField(FormComponent $form, $context): void
    {
        $form->addField(new FieldOptions($this->getEnableFieldName(), [
            'label' => __($this->getNameKey()),
            'description' => __($this->getLabelKey()),
            'options' => [
                ['value' => true, 'label' => __('common.enable')],
            ],
            'value' => $this->plugin->isFeatureEnabled($this->getId(), $context),
            'groupId' => 'langsciFeatures',
        ]));
    }

    /** Add scalar feature enable field to the context API schema. */
    public function addEnableContextSchemaProperty(object $schema): void
    {
        $schema->properties->{$this->getEnableFieldName()} = (object) [
            'type' => 'boolean',
            'apiSummary' => true,
            'validation' => ['nullable'],
        ];
    }

    /** Add feature settings to the context API schema. */
    public function addContextSchemaProperties(object $schema): void
    {
    }

    /** Add feature fields to the container plugin settings form. */
    public function addSettingsFields(FormComponent $form, $context): void
    {
    }

    /** Register feature scheduled tasks. */
    public function registerSchedules(PKPScheduler $scheduler): void
    {
    }
}
