CHANGELOG
=========

0.4.0
-----

* Added Monolog 3 support (Symfony 7.4 LTS compatibility).
* Dropped Monolog 1.x support; require `monolog/monolog` ^2.0 || ^3.1 (Monolog 3.0.x is excluded: `ProcessorInterface` return types are incompatible with the dual Monolog 2/3 `__invoke` implementation).
* Raised minimum PHP to ^7.2.5 || ^8.0.
* Added Monolog 2.x / 3.x matrix in CI (PHP 8.2).

0.3.0
-----

* Added PHP 8 support

0.2.2
-----

* Adjusted composer dependencies to support ^2.0

0.2.1
-----

* Added .Jenkinsfile

0.2.0
-----

* Implemented Monolog ProcessorInterface for CorrelationIdsMonologProcessor

0.1.0
-----

* Added CorrelationIdsMonologProcessor
