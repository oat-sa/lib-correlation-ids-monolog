<?php

// SPDX-FileCopyrightText: 2026 Open Assessment Technologies S.A.
// Copyright (C) 2019-2026 (original work) Open Assessment Technologies S.A.
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace OAT\Library\CorrelationIdsMonolog\Tests\Unit\Processor;

use InvalidArgumentException;
use Monolog\Level;
use Monolog\LogRecord;
use Monolog\Processor\ProcessorInterface;
use OAT\Library\CorrelationIds\Provider\CorrelationIdsHeaderNamesProviderInterface;
use OAT\Library\CorrelationIds\Registry\CorrelationIdsRegistryInterface;
use OAT\Library\CorrelationIdsMonolog\Processor\CorrelationIdsMonologProcessor;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

class CorrelationIdsMonologProcessorTest extends TestCase
{
    /** @var CorrelationIdsRegistryInterface|MockObject */
    private $registryMock;

    /** @var CorrelationIdsHeaderNamesProviderInterface|MockObject */
    private $providerMock;

    /** @var CorrelationIdsMonologProcessor */
    private $subject;

    protected function setUp(): void
    {
        $this->registryMock = $this->createMock(CorrelationIdsRegistryInterface::class);
        $this->providerMock = $this->createMock(CorrelationIdsHeaderNamesProviderInterface::class);

        $this->subject = new CorrelationIdsMonologProcessor($this->registryMock, $this->providerMock);
    }

    public function testItImplementsTheMonologProcessorInterface(): void
    {
        $this->assertInstanceOf(ProcessorInterface::class, $this->subject);
    }

    public function testItCanAddCorrelationIdsLogEntriesToAnEmptyContext(): void
    {
        $this->configureMocksBehavior();

        $record = $this->subject->__invoke([]);

        $this->assertSame(
            [
                'extra' => [
                    CorrelationIdsHeaderNamesProviderInterface::DEFAULT_CURRENT_CORRELATION_ID_HEADER_NAME => 'current',
                    CorrelationIdsHeaderNamesProviderInterface::DEFAULT_PARENT_CORRELATION_ID_HEADER_NAME => 'parent',
                    CorrelationIdsHeaderNamesProviderInterface::DEFAULT_ROOT_CORRELATION_ID_HEADER_NAME => 'root',
                ]
            ],
            $record
        );
    }

    public function testItCanMergeCorrelationIdsLogEntriesToAnExistingContext(): void
    {
        $this->configureMocksBehavior();

        $record = $this->subject->__invoke([
            'extra' => ['some' => 'data']
        ]);

        $this->assertSame(
            [
                'extra' => [
                    'some' => 'data',
                    CorrelationIdsHeaderNamesProviderInterface::DEFAULT_CURRENT_CORRELATION_ID_HEADER_NAME => 'current',
                    CorrelationIdsHeaderNamesProviderInterface::DEFAULT_PARENT_CORRELATION_ID_HEADER_NAME => 'parent',
                    CorrelationIdsHeaderNamesProviderInterface::DEFAULT_ROOT_CORRELATION_ID_HEADER_NAME => 'root',
                ]
            ],
            $record
        );
    }

    public function testItThrowsExceptionOnInvalidRecordType(): void
    {
        $this->registryMock->expects($this->never())->method('getCurrentCorrelationId');
        $this->providerMock->expects($this->never())->method('provideCurrentCorrelationIdHeaderName');

        $this->expectException(InvalidArgumentException::class);

        $this->subject->__invoke('invalid');
    }

    public function testItCanAddCorrelationIdsLogEntriesToAnEmptyLogRecord(): void
    {
        if (!class_exists(LogRecord::class)) {
            $this->markTestSkipped('Monolog 3 LogRecord is not available.');
        }

        $this->configureMocksBehavior();

        $record = $this->subject->__invoke(new LogRecord(
            new \DateTimeImmutable(),
            'test',
            Level::Info,
            'message'
        ));

        $this->assertSame(
            [
                CorrelationIdsHeaderNamesProviderInterface::DEFAULT_CURRENT_CORRELATION_ID_HEADER_NAME => 'current',
                CorrelationIdsHeaderNamesProviderInterface::DEFAULT_PARENT_CORRELATION_ID_HEADER_NAME => 'parent',
                CorrelationIdsHeaderNamesProviderInterface::DEFAULT_ROOT_CORRELATION_ID_HEADER_NAME => 'root',
            ],
            $record->extra
        );
    }

    public function testItCanMergeCorrelationIdsLogEntriesToAnExistingLogRecord(): void
    {
        if (!class_exists(LogRecord::class)) {
            $this->markTestSkipped('Monolog 3 LogRecord is not available.');
        }

        $this->configureMocksBehavior();

        $record = $this->subject->__invoke(new LogRecord(
            new \DateTimeImmutable(),
            'test',
            Level::Info,
            'message',
            [],
            ['some' => 'data']
        ));

        $this->assertSame(
            [
                'some' => 'data',
                CorrelationIdsHeaderNamesProviderInterface::DEFAULT_CURRENT_CORRELATION_ID_HEADER_NAME => 'current',
                CorrelationIdsHeaderNamesProviderInterface::DEFAULT_PARENT_CORRELATION_ID_HEADER_NAME => 'parent',
                CorrelationIdsHeaderNamesProviderInterface::DEFAULT_ROOT_CORRELATION_ID_HEADER_NAME => 'root',
            ],
            $record->extra
        );
    }

    private function configureMocksBehavior(): void
    {
        $this->registryMock
            ->expects($this->once())
            ->method('getCurrentCorrelationId')
            ->willReturn('current');

        $this->registryMock
            ->expects($this->once())
            ->method('getParentCorrelationId')
            ->willReturn('parent');

        $this->registryMock
            ->expects($this->once())
            ->method('getRootCorrelationId')
            ->willReturn('root');

        $this->providerMock
            ->expects($this->once())
            ->method('provideCurrentCorrelationIdHeaderName')
            ->willReturn(CorrelationIdsHeaderNamesProviderInterface::DEFAULT_CURRENT_CORRELATION_ID_HEADER_NAME);

        $this->providerMock
            ->expects($this->once())
            ->method('provideParentCorrelationIdHeaderName')
            ->willReturn(CorrelationIdsHeaderNamesProviderInterface::DEFAULT_PARENT_CORRELATION_ID_HEADER_NAME);

        $this->providerMock
            ->expects($this->once())
            ->method('provideRootCorrelationIdHeaderName')
            ->willReturn(CorrelationIdsHeaderNamesProviderInterface::DEFAULT_ROOT_CORRELATION_ID_HEADER_NAME);
    }
}
