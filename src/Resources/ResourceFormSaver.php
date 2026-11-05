<?php

declare(strict_types=1);

namespace Laraloop\Resources;

use Illuminate\Validation\ValidationException;
use Laraloop\Forms\Form;
use Laraloop\Forms\FormContext;
use Laraloop\Forms\ResourceFormInput;
use Laraloop\Forms\ResourceRelationships;
use Laraloop\Uploads\ResourceUploads;
use RuntimeException;
use Throwable;

/** @internal One Resource save; transport and authorization remain in the controller. */
final class ResourceFormSaver
{
    /** @param array<string, mixed> $input */
    public function save(Form $form, FormContext $context, array $input): void
    {
        $record = $context->record;
        $config = $context->resource;
        $relation = $context->relation;
        assert($record !== null && $config !== null);
        $input = $relation?->normalize($form, $context, $input) ?? $input;
        try {
            $uploads = new ResourceUploads($form, $context);
            $relationships = new ResourceRelationships($form, $context);
            $input = (new ResourceFormInput($form, $context))->normalize($input);
            $validated = $form->validate($context, $relationships->normalize($uploads->normalize($input)));
            try {
                $values = $uploads->store($validated);
            } catch (Throwable $exception) {
                $uploads->discardNew();
                throw $exception;
            }
            $persist = function () use ($form, $context, $values, $config, $record, $relation, $uploads, $relationships, $validated): void {
                try {
                    $form->fill($context, $values);
                    $config->resource->beforeSave($context);
                } catch (Throwable $exception) {
                    $uploads->discardNew();
                    throw $exception;
                }
                $saved = $relation !== null ? $relation->save($record) : $record->save();
                if (! $saved) {
                    $uploads->discardNew();
                    throw new RuntimeException('Resource persistence was cancelled.');
                }
                $relationships->persist($validated);
            };
            if ($relationships->participates()) {
                $record->getConnection()->transaction($persist);
            } else {
                $persist();
            }
        } catch (ValidationException $exception) {
            throw $exception->errorBag('laraloopResource');
        }
        $config->resource->afterSave($context);
        $uploads->prune();
    }
}
