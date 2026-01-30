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

    protected static string $commandName = 'testemail';

    protected static string $description = 'Test if emails are working and display a form to send test emails with custom parameters.';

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
        
        $output->writeln('');
        $output->writeln('from: ' . Convert::raw2att($from));
        $output->writeln('');
        $output->writeln('to: ' . Convert::raw2att($to));
        $output->writeln('');
        $output->writeln('subject: ' . Convert::raw2att($subject));
        $output->writeln('');
        $output->writeln('message: ' . Convert::raw2att($message));
        $output->writeln('');
        $output->writeln('Change values like this: sake testemail --to=a@b.com --from=c@d.com --subject=test --message=hello');

        if ($input->getOption('from')) {
            $output->writeln('');
            $output->writeln('==========================');
            $output->writeln('Outcome');
            $output->writeln('==========================');

            $outcome = mail($to, $subject . ' raw mail', $message);
            $output->writeln('PHP mail sent: ' . ($outcome ? 'NO' : 'CHECK EMAIL TO VERIFY'));

            try {
                $email = new Email($from, $to, $subject . ' silverstripe message', $message);
                $email->sendPlain();
                $outcome = true;
            } catch (\Exception $e) {
                $outcome = false;
                $output->writeln('Mail send error: ' . $e->getMessage());
            }
            $output->writeln('Silverstripe e-mail #1 sent: ' . ($outcome === false ? 'NO' : 'CHECK EMAIL TO VERIFY'));
            $output->writeln('Mail Service Provider: ' . get_class($mailProvider));
            $output->writeln('');
            $output->writeln('<h2>Attempt #2</h2>');
            $email = Email::create($from, $to, $subject);
            $email->text('My plain text email content');
            try {
                $email->send();
                $outcome = true;
            } catch (TransportExceptionInterface $e) {
                $outcome = false;
                $output->writeln('Mail send error: ' . $e->getMessage());
            }
            $output->writeln('Silverstripe e-mail #2 sent: ' . ($outcome === false ? 'NO' : 'CHECK EMAIL TO VERIFY'));
            $output->writeln('Mail Service Provider: ' . get_class($mailProvider));
        }

        return Command::SUCCESS;
    }

    public function getOptions(): array
    {
        return [
            new InputOption('from', null, InputOption::VALUE_OPTIONAL, 'The from email address'),
            new InputOption('to', null, InputOption::VALUE_OPTIONAL, 'The to email address'),
            new InputOption('subject', null, InputOption::VALUE_OPTIONAL, 'The email subject'),
            new InputOption('message', null, InputOption::VALUE_OPTIONAL, 'The email message body'),
        ];
    }
}
