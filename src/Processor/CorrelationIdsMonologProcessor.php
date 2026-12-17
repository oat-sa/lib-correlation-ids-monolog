<?php declare(strict_types=1);
/**
 * This program is free software; you can redistribute it and/or
 * modify it under the terms of the GNU General Public License
 * as published by the Free Software Foundation; under version 2
 * of the License (non-upgradable).
 *
 * This program is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
 * GNU General Public License for more details.
 *
 * You should have received a copy of the GNU General Public License
 * along with this program; if not, write to the Free Software
 * Foundation, Inc., 51 Franklin Street, Fifth Floor, Boston, MA  02110-1301, USA.
 *
 * Copyright (c) 2019 (original work) Open Assessment Technologies SA;
 */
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