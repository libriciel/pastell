<?php

declare(strict_types=1);

namespace Pastell\Command\User;

use Pastell\Command\BaseCommand;
use Pastell\Service\Entite\EntityInfoService;
use Pastell\Service\Entite\RootEntity;
use Pastell\Service\Utilisateur\PasswordInvalidationService;
use Pastell\Service\Utilisateur\UserInfoService;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;

#[AsCommand(
    name: 'app:user:invalidate-password',
    description: 'Invalidate the local password of a user, of the users of an entity or of all users',
)]
final class InvalidatePassword extends BaseCommand
{
    private const OPTION_LOGIN = 'login';
    private const OPTION_ENTITY = 'entity';
    private const OPTION_ALL = 'all';
    private const OPTION_WITH_CHILDREN = 'with-children';
    private const OPTION_WITH_TOKENS = 'with-tokens';
    private const OPTION_FORCE = 'force';

    private bool $force = false;

    public function __construct(
        private readonly PasswordInvalidationService $passwordInvalidationService,
        private readonly UserInfoService $userInfoService,
        private readonly EntityInfoService $entityInfoService,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this
            ->addOption(self::OPTION_LOGIN, null, InputOption::VALUE_REQUIRED, 'User login')
            ->addOption(self::OPTION_ENTITY, null, InputOption::VALUE_REQUIRED, 'Base entity id (id_e) of the users')
            ->addOption(self::OPTION_ALL, null, InputOption::VALUE_NONE, 'All users')
            ->addOption(self::OPTION_WITH_CHILDREN, null, InputOption::VALUE_NONE, 'Also the users of the child entities')
            ->addOption(self::OPTION_WITH_TOKENS, null, InputOption::VALUE_NONE, 'Also delete the API tokens')
            ->addOption(self::OPTION_FORCE, 'f', InputOption::VALUE_NONE, 'Do not ask for confirmation')
        ;
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $login = $input->getOption(self::OPTION_LOGIN);
        $id_e = $input->getOption(self::OPTION_ENTITY);
        $all = $input->getOption(self::OPTION_ALL);
        $with_children = $input->getOption(self::OPTION_WITH_CHILDREN);
        $with_tokens = $input->getOption(self::OPTION_WITH_TOKENS);
        $this->force = $input->getOption(self::OPTION_FORCE);

        $scope_count = count(array_filter([$login !== null, $id_e !== null, $all]));
        if ($scope_count !== 1) {
            $this->getIO()->error('Une et une seule des options --login, --entity ou --all doit être fournie');
            return Command::INVALID;
        }
        if ($with_children && $id_e === null) {
            $this->getIO()->error("L'option --with-children ne peut être utilisée qu'avec --entity");
            return Command::INVALID;
        }
        if (!$this->force && !$input->isInteractive()) {
            $this->getIO()->error("L'option --force est requise en mode non interactif");
            return Command::INVALID;
        }

        if ($login !== null) {
            return $this->invalidateUser($login, $with_tokens);
        }
        if ($id_e !== null) {
            return $this->invalidateEntity($id_e, $with_children, $with_tokens);
        }
        return $this->invalidateAll($with_tokens);
    }

    private function invalidateUser(string $login, bool $with_tokens): int
    {
        $user_info = $this->userInfoService->getInfoByLogin($login);
        if ($user_info === null) {
            $this->getIO()->error(sprintf("L'utilisateur %s n'existe pas", $login));
            return Command::FAILURE;
        }
        if (!$this->confirm(sprintf("le mot de passe de l'utilisateur %s (id_u=%s)", $login, $user_info['id_u']), $with_tokens)) {
            return Command::SUCCESS;
        }
        $this->passwordInvalidationService->invalidate((int)$user_info['id_u'], $with_tokens);
        $this->getIO()->success(sprintf("Le mot de passe de l'utilisateur %s a été invalidé", $login));
        return Command::SUCCESS;
    }

    private function invalidateEntity(string $id_e, bool $with_children, bool $with_tokens): int
    {
        if (!ctype_digit($id_e)) {
            $this->getIO()->error(sprintf("L'identifiant d'entité %s est invalide", $id_e));
            return Command::INVALID;
        }
        $id_e = (int)$id_e;
        if ($id_e !== RootEntity::ID_E && $this->entityInfoService->getInfo($id_e) === null) {
            $this->getIO()->error(sprintf("L'entité %d n'existe pas", $id_e));
            return Command::FAILURE;
        }
        $target = sprintf("les mots de passe des utilisateurs de l'entité %d", $id_e);
        if ($with_children) {
            $target .= ' et de ses entités filles';
        }
        if (!$this->confirm($target, $with_tokens)) {
            return Command::SUCCESS;
        }
        $invalidated_count = $this->passwordInvalidationService->invalidateByEntity($id_e, $with_children, $with_tokens);
        $this->getIO()->success(sprintf("%d mot(s) de passe invalidé(s) pour l'entité %d", $invalidated_count, $id_e));
        return Command::SUCCESS;
    }

    private function invalidateAll(bool $with_tokens): int
    {
        if (!$this->confirm('les mots de passe de tous les utilisateurs', $with_tokens)) {
            return Command::SUCCESS;
        }
        $invalidated_count = $this->passwordInvalidationService->invalidateAll($with_tokens);
        $this->getIO()->success(sprintf('%d mot(s) de passe invalidé(s)', $invalidated_count));
        return Command::SUCCESS;
    }

    private function confirm(string $target, bool $with_tokens): bool
    {
        if ($this->force) {
            return true;
        }
        if ($with_tokens) {
            $target .= ' ainsi que les jetons API associés';
        }
        $answer = $this->getIO()->ask(sprintf('Etes-vous sûr de vouloir invalider %s (o/N) ?', $target));
        if ($answer !== 'o') {
            $this->getIO()->writeln("Aucun mot de passe n'a été invalidé");
            return false;
        }
        return true;
    }
}
