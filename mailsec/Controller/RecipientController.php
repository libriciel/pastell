<?php

declare(strict_types=1);

namespace Mailsec\Controller;

use CSRFToken;
use DonneesFormulaireException;
use Exception;
use FileUploader;
use Flow\FileLockException;
use Flow\FileOpenException;
use Flow\Request as FlowRequest;
use Gabarit;
use JsonException;
use Libriciel\OfficeClients\Fusion\Exception\InvalidTemplateException;
use LogicException;
use Mailsec\Exception\InvalidKeyException;
use Mailsec\Exception\MissingPasswordException;
use Mailsec\Exception\NotEditableResponseException;
use Mailsec\Exception\UnableToExecuteActionException;
use Mailsec\Exception\UnavailableMailException;
use ManifestFactory;
use NotFoundException;
use ObjectInstancier;
use ObjectInstancierFactory;
use Pastell\Service\DonneesFormulaire\DonneesFormulaireChunkUploadService;
use Pastell\Service\Mailsec\MailsecAccessService;
use Pastell\Service\Mailsec\MailsecFileService;
use Pastell\Service\Mailsec\MailsecResponseService;
use PastellTimer;
use Recuperateur;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;
use Symfony\Component\Routing\Attribute\Route;
use Throwable;
use UnrecoverableException;

final class RecipientController extends AbstractController
{
    // The recipient is not a Pastell user and the response is a document, not a connector
    private const RECIPIENT_ID_U = 0;
    private const RESPONSE_ID_CE = 0;

    private ObjectInstancier $objectInstancier;
    private Gabarit $gabarit;
    private ManifestFactory $manifestFactory;
    private PastellTimer $pastellTimer;
    private MailsecAccessService $mailsecAccessService;
    private MailsecResponseService $mailsecResponseService;
    private MailsecFileService $mailsecFileService;

    public function __construct()
    {
        $this->objectInstancier = ObjectInstancierFactory::getObjetInstancier();
        $this->mailsecAccessService = $this->objectInstancier->getInstance(MailsecAccessService::class);
        $this->mailsecResponseService = $this->objectInstancier->getInstance(MailsecResponseService::class);
        $this->mailsecFileService = $this->objectInstancier->getInstance(MailsecFileService::class);
        $this->gabarit = $this->objectInstancier->getInstance(Gabarit::class);
        $this->manifestFactory = $this->objectInstancier->getInstance(ManifestFactory::class);
        $this->pastellTimer = $this->objectInstancier->getInstance(PastellTimer::class);
    }

    #[Route('/mail/invalid', name: 'mailsec_recipient_invalid', methods: ['GET'])]
    public function invalid(): Response
    {
        return $this->render('websec/invalid.html.twig', [
            'page_title' => 'Mail sécurisé invalide',
            'gabarit' => $this->gabarit,
            'manifest_info' => $this->manifestFactory->getPastellManifest(),
            'timer' => $this->pastellTimer,
        ]);
    }

    #[Route('/mail/unavailable', name: 'mailsec_recipient_unavailable', methods: ['GET'])]
    public function unavailable(): Response
    {
        return $this->render('websec/unavailable.html.twig', [
            'page_title' => 'Mail sécurisé indisponible',
            'gabarit' => $this->gabarit,
            'manifest_info' => $this->manifestFactory->getPastellManifest(),
            'timer' => $this->pastellTimer,
        ]);
    }

    /**
     * @throws MissingPasswordException
     * @throws InvalidKeyException
     * @throws NotFoundException
     * @throws UnavailableMailException
     * @throws TransportExceptionInterface
     * @throws InvalidTemplateException
     * @throws Exception
     */
    #[Route('/mail/{key}', name: 'mailsec_recipient_index', methods: ['GET'])]
    public function index(string $key, Request $request): Response
    {
        $mailSecInfo = $this->mailsecAccessService->getMailsecInfo($key, $request);

        return $this->render('websec/index.html.twig', [
            'page_title' => $mailSecInfo->denomination_entite . ' - Mail sécurisé',
            'gabarit' => $this->gabarit,
            'manifest_info' => $this->manifestFactory->getPastellManifest(),
            'timer' => $this->pastellTimer,
            'reponse_url' => $this->generateUrl('mailsec_recipient_reply', ['key' => $key]),
            'recuperation_fichier_url' => $this->generateUrl(
                'mailsec_recipient_downloadFile',
                ['key' => $key]
            ),
            'reponse_recuperation_fichier_url' => $this->generateUrl(
                'mailsec_recipient_downloadFile',
                ['key' => $key, 'fichier_reponse' => true]
            ),
            'download_all_link' => $this->generateUrl(
                'mailsec_recipient_downloadFiles',
                ['key' => $key]
            ),
            'inject' => [
                'id_e' => $mailSecInfo->id_e,
                'id_d' => $mailSecInfo->id_d,
                'action' => '',
                'id_ce' => false,
                'key' => $key,
            ],
            'mailSecInfo' => $mailSecInfo,
            'donneesFormulaire' => $mailSecInfo->donneesFormulaire,
            'fieldDataList' => $mailSecInfo->fieldDataList,
        ]);
    }

    /**
     * @throws MissingPasswordException
     * @throws InvalidKeyException
     * @throws NotFoundException
     * @throws UnavailableMailException
     */
    #[Route('/mail/{key}/captcha', name: 'mailsec_recipient_captcha', methods: ['GET'])]
    public function captcha(string $key, Request $request): Response
    {
        return $this->render('websec/captcha.html.twig', [
            'page_title' => 'Accéder au mail sécurisé',
            'gabarit' => $this->gabarit,
            'manifest_info' => $this->manifestFactory->getPastellManifest(),
            'timer' => $this->pastellTimer,
            'mail_url' => $this->generateUrl('mailsec_recipient_index', ['key' => $key]),
        ]);
    }

    /**
     * @throws MissingPasswordException
     * @throws NotFoundException
     * @throws InvalidKeyException
     * @throws UnavailableMailException
     */
    #[Route('/mail/{key}/password', name: 'mailsec_recipient_password', methods: ['GET', 'POST'])]
    public function password(string $key, Request $request): Response
    {
        if ($request->isMethod(Request::METHOD_POST)) {
            $password = $request->request->get('password');
            if ($this->mailsecAccessService->verifyPassword($key, $password)) {
                $ip = $request->getClientIp();
                $request->getSession()->set("consult_ok_{$key}_{$ip}", true);
                return $this->redirectToRoute('mailsec_recipient_index', ['key' => $key]);
            }
            $this->addFlash('danger', 'Le mot de passe est incorrect');
        }
        return $this->render('websec/password.html.twig', [
            'page_title' => 'Mot de passe Mail sécurisé',
            'gabarit' => $this->gabarit,
            'manifest_info' => $this->manifestFactory->getPastellManifest(),
            'timer' => $this->pastellTimer,
            'key' => $key,
        ]);
    }

    /**
     * @throws NotEditableResponseException
     * @throws UnrecoverableException
     * @throws NotFoundException
     * @throws InvalidKeyException
     * @throws MissingPasswordException
     * @throws UnavailableMailException
     * @throws TransportExceptionInterface
     * @throws Throwable
     * @throws Exception
     * @throws InvalidTemplateException
     */
    #[Route('/mail/{key}/reply', name: 'mailsec_recipient_reply', methods: ['GET', 'POST'])]
    public function reply(string $key, Request $request): Response
    {
        $recuperateur = new Recuperateur($request->request->all());
        $is_add_request = $request->request->get('ajouter') === 'ajouter';

        $mailSecInfo = $this->mailsecAccessService->getMailsecInfo($key, $request);
        $this->mailsecResponseService->checkResponseCanBeEdited($mailSecInfo);

        $mailSecInfo = $this->mailsecResponseService->createDocumentResponse($mailSecInfo);
        if ($request->isMethod(Request::METHOD_POST)) {
            $this->mailsecResponseService->save($mailSecInfo, $recuperateur, new FileUploader());
            if ($is_add_request) {
                return $this->redirectToRoute('mailsec_recipient_reply', ['key' => $key]);
            }
            try {
                $this->mailsecResponseService->checkIsValidable($mailSecInfo);
            } catch (UnrecoverableException $e) {
                $this->addFlash('danger', $e->getMessage());
                return $this->redirectToRoute('mailsec_recipient_reply', ['key' => $key]);
            }

            return $this->redirectToRoute('mailsec_recipient_validate', ['key' => $key]);
        }

        return $this->render('websec/reply.html.twig', [
            'page_title' => $mailSecInfo->denomination_entite . ' - Réponse à un mail sécurisé',
            'gabarit' => $this->gabarit,
            'manifest_info' => $this->manifestFactory->getPastellManifest(),
            'timer' => $this->pastellTimer,
            'reponse_url' => $this->generateUrl('mailsec_recipient_reply', ['key' => $key]),
            'suppression_fichier_url' => $this->generateUrl(
                'mailsec_recipient_deleteFile',
                ['key' => $key]
            ),
            'recuperation_fichier_url' => $this->generateUrl(
                'mailsec_recipient_downloadFile',
                ['key' => $key]
            ),
            'reponse_recuperation_fichier_url' => $this->generateUrl(
                'mailsec_recipient_downloadFile',
                ['key' => $key, 'fichier_reponse' => true]
            ),
            'download_all_link' => $this->generateUrl(
                'mailsec_recipient_downloadFiles',
                ['key' => $key]
            ),
            'inject' => [
                'id_e' => $mailSecInfo->id_e,
                'id_d' => $mailSecInfo->id_d_reponse,
                'action' => '',
                'id_ce' => false,
                'key' => $key,
            ],
            'mailSecInfo' => $mailSecInfo,
            'donneesFormulaire' => $mailSecInfo->donneesFormulaire,
            'fieldDataList' => $mailSecInfo->fieldDataList,
        ]);
    }

    /**
     * @throws NotEditableResponseException
     * @throws TransportExceptionInterface
     * @throws InvalidKeyException
     * @throws NotFoundException
     * @throws MissingPasswordException
     * @throws UnavailableMailException
     * @throws InvalidTemplateException
     * @throws JsonException
     * @throws Exception
     */
    #[Route('/mail/{key}/validate', name: 'mailsec_recipient_validate', methods: ['GET', 'POST'])]
    public function validate(string $key, Request $request): Response
    {
        $mailSecInfo = $this->mailsecAccessService->getMailsecInfo($key, $request);
        if ($request->isMethod(Request::METHOD_POST)) {
            try {
                $this->mailsecResponseService->validateResponse($mailSecInfo);
            } catch (UnableToExecuteActionException $e) {
                $this->addFlash('danger', $e->getMessage());
                return $this->redirectToRoute('mailsec_recipient_reply', ['key' => $key]);
            }
            $this->addFlash('info', 'Votre réponse a été envoyée');
            return $this->redirectToRoute('mailsec_recipient_index', ['key' => $key]);
        }

        return $this->render('websec/validate.html.twig', [
            'page_title' => $mailSecInfo->denomination_entite . ' - Mail sécurisé - Validation de la réponse',
            'gabarit' => $this->gabarit,
            'manifest_info' => $this->manifestFactory->getPastellManifest(),
            'timer' => $this->pastellTimer,
            'reponse_url' => $this->generateUrl('mailsec_recipient_reply', ['key' => $key]),
            'validation_url' => $this->generateUrl('mailsec_recipient_validate', ['key' => $key]),
            'suppression_fichier_url' => $this->generateUrl(
                'mailsec_recipient_deleteFile',
                ['key' => $key]
            ),
            'recuperation_fichier_url' => $this->generateUrl(
                'mailsec_recipient_downloadFile',
                ['key' => $key]
            ),
            'reponse_recuperation_fichier_url' => $this->generateUrl(
                'mailsec_recipient_downloadFile',
                ['key' => $key, 'fichier_reponse' => true]
            ),
            'download_all_link' => $this->generateUrl(
                'mailsec_recipient_downloadFiles',
                ['key' => $key]
            ),
            'inject' => [
                'id_e' => $mailSecInfo->id_e,
                'id_d' => $mailSecInfo->id_d,
                'action' => '',
                'id_ce' => false,
                'key' => $key,
            ],
            'mailSecInfo' => $mailSecInfo,
            'donneesFormulaire' => $mailSecInfo->donneesFormulaire,
            'fieldDataList' => $mailSecInfo->fieldDataList,
        ]);
    }

    /**
     * @throws MissingPasswordException
     * @throws InvalidKeyException
     * @throws UnavailableMailException
     * @throws NotFoundException
     * @throws UnrecoverableException
     * @throws DonneesFormulaireException
     * @throws FileLockException
     * @throws FileOpenException
     * @throws LogicException
     * @throws Exception
     */
    #[Route('/mail/{key}/chunkUpload', name: 'mailsec_recipient_chunkUpload', methods: ['GET', 'POST'])]
    public function chunkUpload(string $key, Request $request): Response
    {
        $parameters = $request->isMethod(Request::METHOD_POST) ? $request->request : $request->query;
        $field = (string) $parameters->get('field');
        $flowRequest = new FlowRequest($parameters->all(), $this->getUploadedChunk($request));
        $is_chunk_test = $request->isMethod(Request::METHOD_GET);

        $mailSecInfo = $this->mailsecAccessService->peekMailsecInfo($key, $request);
        try {
            $this->mailsecResponseService->checkResponseCanBeEdited($mailSecInfo);
        } catch (NotEditableResponseException) {
            return new Response('KO', Response::HTTP_FORBIDDEN);
        }

        $mailSecInfo = $this->mailsecResponseService->createDocumentResponse($mailSecInfo);
        try {
            $donneesFormulaireChunkUploadResult = $this->objectInstancier
                ->getInstance(DonneesFormulaireChunkUploadService::class)
                ->uploadChunk(
                    (int) $mailSecInfo->id_e,
                    self::RECIPIENT_ID_U,
                    (string) $mailSecInfo->id_d_reponse,
                    self::RESPONSE_ID_CE,
                    $field,
                    $flowRequest,
                    $is_chunk_test
                );
        } catch (UnrecoverableException $e) {
            // Plain text: Flow displays the response body and the message contains the requested field
            return new Response(
                $e->getMessage(),
                Response::HTTP_BAD_REQUEST,
                ['Content-Type' => 'text/plain; charset=UTF-8']
            );
        }
        foreach ($donneesFormulaireChunkUploadResult->on_change_action_result_list as $onChangeActionResult) {
            if (!$onChangeActionResult->success) {
                $this->addFlash('danger', $onChangeActionResult->message);
            } elseif ($onChangeActionResult->message) {
                $this->addFlash('info', $onChangeActionResult->message);
            }
        }

        return new JsonResponse(
            ['csrf_token' => $this->objectInstancier->getInstance(CSRFToken::class)->getCSRFToken()],
            $donneesFormulaireChunkUploadResult->chunkUploadStatus->getHttpStatusCode()
        );
    }

    // Flow expects the $_FILES format; an empty array prevents it from reading the $_FILES superglobal
    private function getUploadedChunk(Request $request): array
    {
        $uploadedFile = $request->files->get('file');
        if (!$uploadedFile instanceof UploadedFile) {
            return [];
        }
        return [
            'name' => $uploadedFile->getClientOriginalName(),
            'type' => $uploadedFile->getClientMimeType(),
            'tmp_name' => $uploadedFile->getPathname(),
            'error' => $uploadedFile->getError(),
            'size' => $uploadedFile->getSize(),
        ];
    }

    /**
     * @throws NotEditableResponseException
     * @throws NotFoundException
     * @throws InvalidKeyException
     * @throws MissingPasswordException
     * @throws DonneesFormulaireException
     * @throws UnavailableMailException
     * @throws TransportExceptionInterface
     * @throws Throwable
     * @throws Exception
     * @throws InvalidTemplateException
     */
    #[Route('/mail/{key}/deleteFile', name: 'mailsec_recipient_deleteFile', methods: ['GET'])]
    public function deleteFile(string $key, Request $request): Response
    {
        $field = (string) $request->query->get('field');
        $num = $request->query->getInt('num');

        $mailSecInfo = $this->mailsecAccessService->getMailsecInfo($key, $request);
        $this->mailsecResponseService->checkResponseCanBeEdited($mailSecInfo);

        try {
            $this->mailsecFileService->deleteResponseFile($mailSecInfo, $field, $num);
        } catch (NotFoundException $e) {
            $this->addFlash('danger', $e->getMessage());
        }
        return $this->redirectToRoute('mailsec_recipient_reply', ['key' => $key]);
    }

    /**
     * @throws MissingPasswordException
     * @throws InvalidKeyException
     * @throws NotFoundException
     * @throws UnavailableMailException
     * @throws UnrecoverableException
     * @throws TransportExceptionInterface
     * @throws Throwable
     * @throws Exception
     * @throws InvalidTemplateException
     */
    #[Route('/mail/{key}/downloadFile', name: 'mailsec_recipient_downloadFile', methods: ['GET'])]
    public function downloadFile(string $key, Request $request): Response
    {
        $field = (string) $request->query->get('field');
        $num = $request->query->getInt('num');
        $is_response_file = (bool) $request->query->get('fichier_reponse');

        $mailSecInfo = $this->mailsecAccessService->getMailsecInfo($key, $request);

        try {
            $documentFile = $this->mailsecFileService
                ->getFileToDownload($mailSecInfo, $field, $num, $is_response_file);
        } catch (NotFoundException $e) {
            $this->addFlash('danger', $e->getMessage());
            return $this->redirectToRoute('mailsec_recipient_index', ['key' => $key]);
        }

        $response = $this->file($documentFile->path, $documentFile->name);
        $response->headers->set('Content-Type', $documentFile->content_type);
        return $response;
    }

    /**
     * @throws MissingPasswordException
     * @throws InvalidKeyException
     * @throws UnavailableMailException
     * @throws NotFoundException
     * @throws TransportExceptionInterface
     * @throws Throwable
     * @throws Exception
     * @throws InvalidTemplateException
     */
    #[Route('/mail/{key}/downloadFiles', name: 'mailsec_recipient_downloadFiles', methods: ['GET'])]
    public function downloadFiles(string $key, Request $request): Response
    {
        $field = (string) $request->query->get('field');
        $is_response_file = (bool) $request->query->get('fichier_reponse');

        $mailSecInfo = $this->mailsecAccessService->getMailsecInfo($key, $request);

        \ob_start();
        try {
            $this->mailsecFileService->sendArchive($mailSecInfo, $field, $is_response_file);
        } catch (NotFoundException $e) {
            $this->addFlash('danger', $e->getMessage());
            return $this->redirectToRoute('mailsec_recipient_index', ['key' => $key]);
        } finally {
            $content = (string) \ob_get_clean();
        }

        $response = new Response($content);
        $response->headers->set('Content-Type', 'application/zip');
        return $response;
    }
}
