<?php

// SPDX-FileCopyrightText: 2026 Open Assessment Technologies S.A.
// Copyright (C) 2019-2026 (original work) Open Assessment Technologies S.A.
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace OAT\Library\CorrelationIdsMonolog\Processor;

use InvalidArgumentException;
use Monolog\LogRecord;
use Monolog\Processor\ProcessorInterface;
use OAT\Library\CorrelationIds\Provider\CorrelationIdsHeaderNamesProvider;
use OAT\Library\CorrelationIds\Provider\CorrelationIdsHeaderNamesProviderInterface;
use OAT\Library\CorrelationIds\Registry\CorrelationIdsRegistryInterface;

class CorrelationIdsMonologProcessor implements ProcessorInterface
{
    /** @var CorrelationIdsRegistryInterface */
    private $registry;

    /** @var CorrelationIdsHeaderNamesProviderInterface */
    private $provider;

    public function __construct(
        CorrelationIdsRegistryInterface $registry,
        ?CorrelationIdsHeaderNamesProviderInterface $provider = null
    ) {
        $this->registry = $registry;
        $this->provider = $provider ?? new CorrelationIdsHeaderNamesProvider();
    }

    /**
     * @param array|LogRecord $record
     *
     * @return array|LogRecord
     */
    public function __invoke($record)
    {
        if (is_array($record)) {
            return $this->processArrayRecord($record);
        }

        if (class_exists(LogRecord::class) && $record instanceof LogRecord) {
            return $this->processLogRecord($record);
        }

        throw new InvalidArgumentException(
            sprintf(
                'Record must be an array or Monolog\LogRecord, %s given.',
                is_object($record) ? get_class($record) : gettype($record)
            )
        );
    }

    private function buildCorrelationIdsContext(): array
    {
        return [
            $this->provider->provideCurrentCorrelationIdHeaderName() => $this->registry->getCurrentCorrelationId(),
            $this->provider->provideParentCorrelationIdHeaderName() => $this->registry->getParentCorrelationId(),
            $this->provider->provideRootCorrelationIdHeaderName() => $this->registry->getRootCorrelationId(),
        ];
    }

    private function processArrayRecord(array $record): array
    {
        $record['extra'] = array_merge($record['extra'] ?? [], $this->buildCorrelationIdsContext());

        return $record;
    }

    /**
     * @param LogRecord $record
     *
     * @return LogRecord
     */
    private function processLogRecord($record)
    {
        $record->extra = array_merge($record->extra, $this->buildCorrelationIdsContext());

        return $record;
    }
}