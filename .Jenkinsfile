pipeline {
    agent {
        label 'master'
    }
    stages {
        stage('Tests') {
            matrix {
                axes {
                    axis {
                        name 'MONOLOG'
                        values '2.0', '3.0'
                    }
                }
                agent {
                    docker {
                        image 'jitesoft/composer:8.2'
                    }
                }
                environment {
                    HOME = '.'
                }
                stages {
                    stage('Install and test') {
                        steps {
                            checkout scm
                            withCredentials([string(credentialsId: 'jenkins_github_token', variable: 'GIT_TOKEN')]) {
                                sh(
                                    label: 'Install/Update sources from Composer',
                                    script: '''
                                        COMPOSER_AUTH="{\\"github-oauth\\":{\\"github.com\\":\\"$GIT_TOKEN\\"}}" \\
                                            composer install --no-interaction --no-ansi --no-progress
                                    '''
                                )
                                sh(
                                    label: "Pin Monolog ${MONOLOG}",
                                    script: '''
                                        COMPOSER_AUTH="{\\"github-oauth\\":{\\"github.com\\":\\"$GIT_TOKEN\\"}}" \\
                                            composer require --no-interaction --no-ansi --no-progress --with-all-dependencies \\
                                                "monolog/monolog:^$MONOLOG"
                                    '''
                                )
                            }
                            sh(
                                label: 'Run tests',
                                script: './vendor/bin/phpunit'
                            )
                        }
                    }
                }
            }
        }
    }
}