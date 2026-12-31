<?php

declare(strict_types=1);

namespace Pastell\Service\Utilisateur;

use ConfigurationSQL;
use Date;
use DocumentCreationService;
use DocumentSQL;
use DonneesFormulaireFactory;
use ForbiddenException;
use JournalEventType;
use NotFoundException;
use NotificationMail;
use Pastell\Mailer\Mailer;
use Pastell\Service\Journal\JournalEntryService;
use PasswordGenerator;
use Symfony\Bridge\Twig\Mime\TemplatedEmail;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;
use Symfony\Component\Mime\Address;
use UnrecoverableException;
use UtilisateurNewEmailSQL;
use UtilisateurSQL;

final class UserEmailChangeService
{
    private const REQUEST_VALIDITY = '-1 day';
    private const DOCUMENT_TYPE = 'changement-email';
    private const NOTIFICATION_ACTION = 'creation';

    public function __construct(
        private readonly UtilisateurNewEmailSQL $utilisateurNewEmailSQL,
        private readonly PasswordGenerator $passwordGenerator,
        private readonly UtilisateurSQL $utilisateurSQL,
        private readonly DocumentCreationService $documentCreationService,
        private readonly DocumentSQL $documentSQL,
        private readonly DonneesFormulaireFactory $donneesFormulaireFactory,
        private readonly NotificationMail $notificationMail,
        private readonly UserPasswordService $userPasswordService,
        private readonly Mailer $mailer,
        private readonly JournalEntryService $journalEntryService,
        private readonly ConfigurationSQL $configurationSQL,
        private readonly string $site_base,
        private readonly string $plateforme_mail,
    ) {
    }

    /**
     * @throws UnrecoverableException
     * @throws TransportExceptionInterface
     */
    public function requestChange(int $id_u, string $password, string $email): void
    {
        if (!$this->userPasswordService->verifyPassword($id_u, $password)) {
            throw new UnrecoverableException('Le mot de passe est incorrect.');
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new UnrecoverableException("L'email que vous avez saisi ne semble pas être valide");
        }
        $utilisateur_info = $this->utilisateurSQL->getInfo($id_u);
        $confirmation_password = $this->createRequest($id_u, $email);

        $libelle_plateforme_mail = $this->configurationSQL->getLibellePlateformeMail();
        $templatedEmail = new TemplatedEmail()
            ->from(new Address($this->plateforme_mail, $libelle_plateforme_mail))
            ->to($email)
            ->subject('[Pastell] Changement de mail sur Pastell')
            ->htmlTemplate('changement-email.html.twig')
            ->context([
                'link' => sprintf(
                    '%s/Utilisateur/modifEmailConfirm?password=%s',
                    $this->site_base,
                    $confirmation_password
                ),
            ]);
        $this->mailer->send($templatedEmail);

        $this->journalEntryService->add(
            JournalEventType::USER_MODIFICATION,
            (int)$utilisateur_info['id_e'],
            JournalEntryService::NO_ID_D,
            'change-email',
            "Demande de changement d'email initiée {$utilisateur_info['email']} -> $email"
        );
    }

    public function createRequest(int $id_u, string $email): string
    {
        $this->utilisateurNewEmailSQL->delete($id_u);
        $password = $this->passwordGenerator->getPassword();
        $this->utilisateurNewEmailSQL->insert($id_u, $email, $password, date(Date::DATE_ISO));
        return $password;
    }

    public function getValidRequest(string $password): ?array
    {
        $min_date = date(Date::DATE_ISO, strtotime(self::REQUEST_VALIDITY));
        return $this->utilisateurNewEmailSQL->getByPasswordSince($password, $min_date);
    }

    public function deleteRequest(int $id_u): void
    {
        $this->utilisateurNewEmailSQL->delete($id_u);
    }

    /**
     * @throws ForbiddenException
     * @throws NotFoundException
     * @throws UnrecoverableException
     * @throws TransportExceptionInterface
     */
    public function confirmRequest(string $password): bool
    {
        $request_info = $this->getValidRequest($password);
        if ($request_info === null) {
            return false;
        }
        $id_u = (int)$request_info['id_u'];
        $utilisateur_info = $this->utilisateurSQL->getInfo($id_u);
        $id_d = $this->createChangeEmailDocument($utilisateur_info, $request_info['email']);
        $this->deleteRequest($id_u);

        $this->notificationMail->notify(
            (int)$utilisateur_info['id_e'],
            $id_d,
            self::NOTIFICATION_ACTION,
            self::DOCUMENT_TYPE,
            $utilisateur_info['login'] . " a fait une demande de changement d'email"
        );
        return true;
    }

    /**
     * @throws ForbiddenException
     * @throws NotFoundException
     * @throws UnrecoverableException
     */
    private function createChangeEmailDocument(array $utilisateur_info, string $email): string
    {
        $id_d = $this->documentCreationService->createDocument(
            (int)$utilisateur_info['id_e'],
            (int)$utilisateur_info['id_u'],
            self::DOCUMENT_TYPE
        );
        $this->documentSQL->setTitre($id_d, $utilisateur_info['login']);

        $donneesFormulaire = $this->donneesFormulaireFactory->get($id_d);
        $donneesFormulaire->setTabData([
            'id_u' => $utilisateur_info['id_u'],
            'login' => $utilisateur_info['login'],
            'nom' => $utilisateur_info['nom'],
            'prenom' => $utilisateur_info['prenom'],
            'email_actuel' => $utilisateur_info['email'],
            'email_demande' => $email,
        ]);
        return $id_d;
    }
}
