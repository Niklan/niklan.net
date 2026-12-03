<?php

declare(strict_types=1);

namespace Drupal\app_main\StaticPage\About\Form;

use Drupal\app_contract\LanguageAwareStore\LanguageAwareStoreForm;
use Drupal\app_main\StaticPage\About\Repository\AboutSettings;
use Drupal\Core\Form\FormStateInterface;

final class AboutSettingsForm extends LanguageAwareStoreForm {

  #[\Override]
  public function getFormId(): string {
    return 'app_main_about_settings';
  }

  #[\Override]
  public function buildForm(array $form, FormStateInterface $form_state): array {
    $form = parent::buildForm($form, $form_state);

    $this->buildPhotoSettings($form, $form_state);
    $this->buildContentSettings($form, $form_state);
    $this->buildFactsSettings($form, $form_state);

    return $form;
  }

  #[\Override]
  public function submitForm(array &$form, FormStateInterface $form_state): void {
    /**
     * @var array{
     *   media_id: ?string,
     *   title: string,
     *   subtitle: array{value: string},
     *   summary: array{value: string},
     *   description: array{value: string},
     *   career_start_year: int|string,
     *   oldest_client_since: int|string,
     * } $values
     */
    $values = $form_state->getValues();

    $settings = $this->getSettings();
    $settings->setPhotoMediaId($values['media_id']);
    $settings->setTitle($values['title']);
    $settings->setSubtitle($values['subtitle']['value']);
    $settings->setSummary($values['summary']['value']);
    $settings->setDescription($values['description']['value']);
    $settings->setCareerStartYear((int) $values['career_start_year']);
    $settings->setOldestClientSince((int) $values['oldest_client_since']);

    parent::submitForm($form, $form_state);
  }

  public function buildContentSettings(array &$form, FormStateInterface $form_state): void {
    $form['content'] = [
      '#type' => 'fieldset',
      '#title' => $this->stringTranslation->translate('Content'),
    ];

    $form['content']['title'] = [
      '#type' => 'textfield',
      '#title' => $this->stringTranslation->translate('Title'),
      '#description' => $this->stringTranslation->translate('The title of the about page.'),
      '#default_value' => $this->getSettings()->getTitle(),
      '#required' => TRUE,
    ];

    $form['content']['subtitle'] = [
      '#type' => 'text_format',
      '#base_type' => 'textfield',
      '#title' => $this->stringTranslation->translate('Subtitle'),
      '#description' => $this->stringTranslation->translate('The subtitle of the about page.'),
      '#default_value' => $this->getSettings()->getSubtitle(),
      '#allowed_formats' => [AboutSettings::TEXT_FORMAT],
      '#required' => TRUE,
    ];

    $form['content']['summary'] = [
      '#type' => 'text_format',
      '#title' => $this->stringTranslation->translate('Summary'),
      '#description' => $this->stringTranslation->translate('The summary of the about page.'),
      '#default_value' => $this->getSettings()->getSummary(),
      '#allowed_formats' => [AboutSettings::TEXT_FORMAT],
      '#rows' => 3,
      '#required' => TRUE,
    ];

    $form['content']['description'] = [
      '#type' => 'text_format',
      '#title' => $this->stringTranslation->translate('Description'),
      '#description' => $this->stringTranslation->translate('The description of the about page.'),
      '#default_value' => $this->getSettings()->getDescription(),
      '#allowed_formats' => [AboutSettings::TEXT_FORMAT],
      '#rows' => 3,
      '#required' => TRUE,
    ];
  }

  public function buildFactsSettings(array &$form, FormStateInterface $form_state): void {
    $form['facts'] = [
      '#type' => 'fieldset',
      '#title' => $this->stringTranslation->translate('Facts'),
    ];

    $form['facts']['career_start_year'] = [
      '#type' => 'number',
      '#title' => $this->stringTranslation->translate('Career start year'),
      '#description' => $this->stringTranslation->translate('The first fact is calculated from this year and updated on January 1.'),
      '#default_value' => $this->getSettings()->getCareerStartYear(),
      '#min' => 2000,
      '#max' => (int) \date('Y'),
      '#required' => TRUE,
    ];

    $form['facts']['oldest_client_since'] = [
      '#type' => 'number',
      '#title' => $this->stringTranslation->translate('Oldest client since'),
      '#description' => $this->stringTranslation->translate('The second fact is the number of years with the oldest client and is updated on January 1.'),
      '#default_value' => $this->getSettings()->getOldestClientSince(),
      '#min' => 2000,
      '#max' => (int) \date('Y'),
      '#required' => TRUE,
    ];

  }

  #[\Override]
  protected function getSettings(): AboutSettings {
    $settings = $this->getContainer()->get(AboutSettings::class);
    \assert($settings instanceof AboutSettings);

    return $settings;
  }

  private function buildPhotoSettings(array &$form, FormStateInterface $form_state): void {
    $form['photo'] = [
      '#type' => 'fieldset',
      '#title' => $this->stringTranslation->translate('Photo'),
    ];

    $form['photo']['media_id'] = [
      '#type' => 'media_library',
      '#allowed_bundles' => ['image'],
      '#title' => $this->stringTranslation->translate('Photo'),
      '#description' => $this->stringTranslation->translate('Media entity that contains a photo.'),
      '#default_value' => $this->getSettings()->getPhotoMediaId(),
    ];
  }

}
