<?php

declare(strict_types=1);

namespace Pastell\Service\Utilisateur;

use ConfigurationSQL;
use Exception;
use NotFoundException;
use Pastell\Mailer\Mailer;
use Symfony\Bridge\Twig\Mime\TemplatedEmail;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;
use Symfony\Component\Mime\Address;

final class PasswordResetMailService
{
    public function __construct(
        private readonly Mailer $mailer,
        private readonly PasswordResetService $passwordResetService,
        private readonly UserInfoService $userInfoService,
        private readonly ConfigurationSQL $configurationSQL,
        private readonly string $site_base,
        private readonly string $plateforme_mail,
    ) {
    }

    /**
     * @throws NotFoundException
     * @throws TransportExceptionInterface
     * @throws Exception
     */
    public function sendResetMail(int $id_u): void
    {
        $user_info = $this->userInfoService->getExistingInfo($id_u);
        $token = $this->passwordResetService->generateResetToken($id_u);

        $link = \sprintf('%s/Connexion/changementMdp?mail_verif=%s', rtrim($this->site_base, '/'), $token);

        $libelle_plateforme_mail = $this->configurationSQL->getLibellePlateformeMail();
        $templatedEmail = new TemplatedEmail()
            ->from(new Address($this->plateforme_mail, $libelle_plateforme_mail))
            ->to($user_info['email'])
            ->subject('[Pastell] Procédure de modification de mot de passe')
            ->htmlTemplate('oublie-identifiant.html.twig')
            ->context(['link' => $link, 'login' => $user_info['login']]);
        $this->mailer->send($templatedEmail);
    }
}
