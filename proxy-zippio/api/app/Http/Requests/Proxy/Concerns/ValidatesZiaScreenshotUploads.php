<?php

namespace App\Http\Requests\Proxy\Concerns;

use App\Support\ZiaScreenshot;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\ValidationException;

trait ValidatesZiaScreenshotUploads
{
  protected function mergeDecodedJsonFields(): void
  {
    foreach (['history', 'context'] as $key) {
      $value = $this->input($key);
      if (is_string($value) && $value !== '') {
        $decoded = json_decode($value, true);
        if (is_array($decoded)) {
          $this->merge([$key => $decoded]);
        }
      }
    }
  }

  protected function normalizeScreenshotUploads(Validator $validator): void
  {
    if ($validator->errors()->isNotEmpty()) {
      return;
    }

    /** @var array<int, UploadedFile>|null $screenshots */
    $screenshots = $this->file('screenshots');
    if (is_array($screenshots) && $screenshots !== []) {
      if (count($screenshots) > 10) {
        $validator->errors()->add('screenshots', 'You may attach up to 10 screenshots.');

        return;
      }

      $validatedScreenshots = [];
      foreach ($screenshots as $index => $file) {
        if (! $file instanceof UploadedFile) {
          $validator->errors()->add('screenshots.'.$index, 'Screenshot must be a JPEG, PNG, or WebP image up to 5 MB.');

          continue;
        }

        try {
          $validatedScreenshots[] = ZiaScreenshot::validateUploadedFile($file);
        } catch (ValidationException $exception) {
          foreach ($exception->errors() as $field => $messages) {
            foreach ($messages as $message) {
              $validator->errors()->add('screenshots.'.$index.'.'.$field, $message);
            }
          }
        }
      }

      if ($validator->errors()->isEmpty()) {
        $this->merge(['screenshots' => $validatedScreenshots, 'screenshot' => null]);
      }

      return;
    }

    $screenshot = $this->file('screenshot');
    if (! $screenshot instanceof UploadedFile) {
      return;
    }

    try {
      $validated = ZiaScreenshot::validateUploadedFile($screenshot);
    } catch (ValidationException $exception) {
      foreach ($exception->errors() as $field => $messages) {
        foreach ($messages as $message) {
          $validator->errors()->add($field, $message);
        }
      }

      return;
    }

    $this->merge(['screenshot' => $validated, 'screenshots' => null]);
  }
}