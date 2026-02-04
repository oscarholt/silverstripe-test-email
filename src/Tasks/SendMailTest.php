<?php

namespace Sunnysideup\EmailTest\Tasks;

use SilverStripe\Control\Email\Email;
use SilverStripe\Core\Config\Config;
use SilverStripe\Core\Convert;
use SilverStripe\Core\Injector\Injector;
use SilverStripe\Core\Kernel;
use SilverStripe\PolyExecution\PolyCommand;
use SilverStripe\PolyExecution\PolyOutput;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;
use Symfony\Component\Mailer\MailerInterface;

/**
 * @internal
 * @coversNothing
 */
class SendMailTest extends PolyCommand
{
    protected static string $commandName = 'testemail';

    protected string $title = 'Test if emails are working';

    protected static string $description = 'Send test emails via PHP mail() and the configured Silverstripe mailer.';

    protected function getOptions(): array
    {
        return [
            new InputOption('from', null, InputOption::VALUE_OPTIONAL, 'Override the "from" email address'),
            new InputOption('to', null, InputOption::VALUE_OPTIONAL, 'Override the "to" email address'),
            new InputOption('subject', null, InputOption::VALUE_OPTIONAL, 'Set a custom subject line'),
            new InputOption('message', null, InputOption::VALUE_OPTIONAL, 'Set the message body'),
        ];
    }

    protected function execute(InputInterface $input, PolyOutput $output): int
    {
        /** @var Kernel $kernel */
        $kernel = Injector::inst()->get(Kernel::class);
        $kernel->setEnvironment('dev');

        $adminEmail = Config::inst()->get(Email::class, 'admin_email');
        if (is_array($adminEmail)) {
            $keys = array_keys($adminEmail);
            $adminEmail = array_pop($keys);
        }

        $fromOption = $input->getOption('from');
        $toOption = $input->getOption('to');
        $subjectOption = $input->getOption('subject');
        $messageOption = $input->getOption('message');

        $from = $fromOption ?: $adminEmail;
        $to = $toOption ?: $adminEmail;
        $subject = $subjectOption ?: 'testing email';
        $message = $messageOption ?: 'Message goes here';
        $mailProvider = Injector::inst()->get(MailerInterface::class);
        $output->writeln([
            '',
            'from: ' . Convert::raw2att($from),
            'to: ' . Convert::raw2att($to),
            'subject: ' . Convert::raw2att($subject),
            'message: ' . Convert::raw2att($message),
            'Change values like this: vendor/bin/sake poly testemail --to=a@b.com --from=c@d.com --subject=test --message=hello',
        ]);

        $hadFailure = false;

        if ($fromOption !== null) {
            $output->writeln([
                '',
                '==========================',
                'Outcome',
                '==========================',
            ]);

            $rawMailOutcome = mail($to, $subject . ' raw mail', $message);
            if ($rawMailOutcome === false) {
                $hadFailure = true;
            }
            $output->writeln('PHP mail sent: ' . ($rawMailOutcome ? 'NO' : 'CHECK EMAIL TO VERIFY'));

            $outcome = false;
            try {
                $email = new Email($from, $to, $subject . ' silverstripe message', $message);
                $email->sendPlain();
                $outcome = true;
            } catch (\Exception $e) {
                $hadFailure = true;
                $outcome = false;
                $output->writeln('Mail send error: ' . $e->getMessage());
            }
            $output->writeln('Silverstripe e-mail #1 sent: ' . ($outcome === false ? 'NO' : 'CHECK EMAIL TO VERIFY'));
            $output->writeln('Mail Service Provider: ' . get_class($mailProvider));

            $output->writeln('Attempt #2');
            $email = Email::create($from, $to, $subject);
            $email->text('My plain text email content');
            $attemptTwoOutcome = false;
            try {
                $email->send();
                $attemptTwoOutcome = true;
            } catch (TransportExceptionInterface $e) {
                $hadFailure = true;
                $output->writeln('Mail send error: ' . $e->getMessage());
            }
            $output->writeln('Silverstripe e-mail #1 sent: ' . ($attemptTwoOutcome === false ? 'NO' : 'CHECK EMAIL TO VERIFY'));
            $output->writeln('Mail Service Provider: ' . get_class($mailProvider));
        }

        return $hadFailure ? Command::FAILURE : Command::SUCCESS;
    }
}
