<?php

declare(strict_types=1);

namespace Sunnysideup\EmailTest\Tasks;

use SilverStripe\Control\Email\Email;
use SilverStripe\Core\Config\Config;
use SilverStripe\Core\Convert;
use SilverStripe\Core\Injector\Injector;
use SilverStripe\Core\Kernel;
use SilverStripe\Dev\BuildTask;
use SilverStripe\Dev\PolyOutput;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;
use Symfony\Component\Mailer\MailerInterface;

/**
 * @internal
 * @coversNothing
 */
class SendMailTest extends BuildTask
{
    protected string $title = 'Test if emails are working';

    protected static string $commandName = 'test-email';

    protected static string $description = 'Sends test emails via PHP mail and Silverstripe Mailer to verify configuration.';

    public function getOptions(): array
    {
        return [
            InputOption::create('from', null, InputOption::VALUE_OPTIONAL, 'Email address to send from'),
            InputOption::create('to', null, InputOption::VALUE_OPTIONAL, 'Email address to send to'),
            InputOption::create('subject', null, InputOption::VALUE_OPTIONAL, 'Email subject'),
            InputOption::create('message', null, InputOption::VALUE_OPTIONAL, 'Email message body'),
        ];
    }

    protected function execute(InputInterface $input, PolyOutput $output): int
    {
        /** @var Kernel $kernel */
        $kernel = Injector::inst()->get(Kernel::class);
        $kernel->setEnvironment('dev');

        $adminEmail = Config::inst()->get(Email::class, 'admin_email');
        if (is_array($adminEmail)) {
            $adminEmail = (string) array_key_first($adminEmail);
        }

        $from = $input->getOption('from') ?: $adminEmail;
        $to = $input->getOption('to') ?: $adminEmail;
        $subject = $input->getOption('subject') ?: 'testing email';
        $message = $input->getOption('message') ?: 'Message goes here';

        $mailProvider = Injector::inst()->get(MailerInterface::class);

        $output->writeln('From: ' . Convert::raw2att((string) $from));
        $output->writeln('To: ' . Convert::raw2att((string) $to));
        $output->writeln('Subject: ' . Convert::raw2att((string) $subject));
        $output->writeln('Message: ' . Convert::raw2att((string) $message));

        if ($input->getOption('from')) {
            $output->writeln("\n==========================");
            $output->writeln("Outcome");
            $output->writeln("==========================\n");

            // 1. Native PHP Mail
            $outcome = mail((string) $to, $subject . ' raw mail', (string) $message);
            $output->writeln('PHP mail sent: ' . ($outcome ? 'CHECK EMAIL TO VERIFY' : 'NO'));

            // 2. Silverstripe Email (Method 1)
            try {
                $email = Email::create($from, $to, $subject . ' silverstripe message', $message);
                $email->sendPlain();
                $outcome = true;
            } catch (\Exception $e) {
                $outcome = false;
                $output->writeln('Mail send error (Method 1): ' . $e->getMessage());
            }
            $output->writeln('Silverstripe e-mail #1 sent: ' . ($outcome ? 'CHECK EMAIL TO VERIFY' : 'NO'));

            // 3. Silverstripe Email (Method 2)
            $email2 = Email::create($from, $to, $subject);
            $email2->text('My plain text email content');
            try {
                $email2->send();
                $outcome = true;
            } catch (TransportExceptionInterface $e) {
                $outcome = false;
                $output->writeln('Mail send error (Method 2): ' . $e->getMessage());
            }

            $output->writeln('Silverstripe e-mail #2 sent: ' . ($outcome ? 'CHECK EMAIL TO VERIFY' : 'NO'));
            $output->writeln('Mail Service Provider: ' . get_class($mailProvider));
        } else {
            $output->writeln("\nHint: Provide a 'from' option to trigger the send test.");
            $output->writeln("Example: sake dev/tasks/test-email from=me@example.com to=you@example.com");
        }

        return Command::SUCCESS;
    }
}
