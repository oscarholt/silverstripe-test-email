<?php

namespace Sunnysideup\EmailTest\Tasks;

use SilverStripe\Control\Email\Email;
use SilverStripe\Core\Config\Config;
use SilverStripe\Core\Convert;
use SilverStripe\Core\Injector\Injector;
use SilverStripe\Core\Kernel;
use SilverStripe\Dev\BuildTask;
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
class SendMailTest extends BuildTask
{
    protected string $title = 'Test if emails are working';

    protected static string $commandName = 'test-email';

    protected static string $description = 'Test email functionality by sending test messages';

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

        $from = $input->getOption('from') ?: $adminEmail;
        $to = $input->getOption('to') ?: $adminEmail;
        $subject = $input->getOption('subject') ?: 'testing email';
        $message = $input->getOption('message') ?: 'Message goes here';

        $mailProvider = Injector::inst()->get(MailerInterface::class);

        // Display current configuration
        $output->writeln('');
        $output->writeln('Email Test Configuration:');
        $output->writeln('------------------------');
        $output->writeln('From:    ' . Convert::raw2att($from));
        $output->writeln('To:      ' . Convert::raw2att($to));
        $output->writeln('Subject: ' . Convert::raw2att($subject));
        $output->writeln('Message: ' . Convert::raw2att($message));
        $output->writeln('');
        $output->writeln('Change values like this:');
        $output->writeln('sake tasks:test-email --to=a@b.com --from=c@d.com --subject=test --message=hello');
        $output->writeln('');

        // Only send if from parameter was explicitly provided
        if ($input->getOption('from')) {
            $output->writeln('==========================');
            $output->writeln('Outcome');
            $output->writeln('==========================');
            $output->writeln('');

            // Test 1: PHP mail function
            $outcome = mail($to, $subject . ' raw mail', $message);
            $output->writeln('PHP mail sent: ' . ($outcome ? 'CHECK EMAIL TO VERIFY' : 'NO'));

            // Test 2: Silverstripe Email (legacy sendPlain)
            try {
                $email = new Email($from, $to, $subject . ' silverstripe message', $message);
                $email->sendPlain();
                $outcome = true;
            } catch (\Exception $e) {
                $outcome = false;
                $output->error('Mail send error: ' . $e->getMessage());
            }
            $output->writeln('Silverstripe e-mail #1 sent: ' . ($outcome === false ? 'NO' : 'CHECK EMAIL TO VERIFY'));
            $output->writeln('Mail Service Provider: ' . get_class($mailProvider));
            $output->writeln('');

            // Test 3: Silverstripe Email (modern API)
            $output->writeln('Attempt #2');
            $email = Email::create($from, $to, $subject);
            $email->text('My plain text email content');
            try {
                $email->send();
                $outcome = true;
            } catch (TransportExceptionInterface $e) {
                $outcome = false;
                $output->error('Mail send error: ' . $e->getMessage());
            }
            $output->writeln('Silverstripe e-mail #2 sent: ' . ($outcome === false ? 'NO' : 'CHECK EMAIL TO VERIFY'));
            $output->writeln('Mail Service Provider: ' . get_class($mailProvider));

            return Command::SUCCESS;
        }

        return Command::SUCCESS;
    }

    public function getOptions(): array
    {
        return [
            new InputOption('from', null, InputOption::VALUE_OPTIONAL, 'Sender email address'),
            new InputOption('to', null, InputOption::VALUE_OPTIONAL, 'Recipient email address'),
            new InputOption('subject', null, InputOption::VALUE_OPTIONAL, 'Email subject line', 'testing email'),
            new InputOption('message', null, InputOption::VALUE_OPTIONAL, 'Email message body', 'Message goes here'),
        ];
    }
}
