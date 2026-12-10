<?php

declare(strict_types=1);

namespace Pastell\Service\Utilisateur;

use Exception;
use NotFoundException;
use Pastell\Mailer\Mailer;
use Symfony\Bridge\Twig\Mime\TemplatedEmail;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;

final class PasswordResetMailService
{
    public function __construct(
        private readonly Mailer $mailer,
        private readonly PasswordResetService $passwordResetService,
        private readonly UserInfoService $userInfoService,
        private readonly string $site_base,
    ) {
    }

    /**
     * @throws NotFoundException
     * @throws TransportExceptionInterface
     * @throws Exception
     */
    public function sendResetMail(int $id_u): void
    {
        $user_info = $this->userInfoService->getInfo($id_u)
            ?? throw new NotFoundException("L'utilisateur $id_u n'existe pas");
        $token = $this->passwordResetService->generateResetToken($id_u);

        $link = \sprintf('%s/Connexion/changementMdp?mail_verif=%s', $this->site_base, $token);
        $templatedEmail = (new TemplatedEmail())
            ->to($user_info['email'])
            ->subject('[Pastell] Procédure de modification de mot de passe')
            ->htmlTemplate('oublie-identifiant.html.twig')
            ->context(['link' => $link]);
        $this->mailer->send($templatedEmail);
    }
}
