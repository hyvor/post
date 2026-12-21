<?php

namespace App\Api\Public\Controller\Media;

use App\Service\Media\MediaService;
use App\Service\Newsletter\NewsletterService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\HeaderUtils;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Routing\Attribute\Route;

class MediaController extends AbstractController
{

    public function __construct(
        private MediaService $mediaService
    ) {}

    #[Route('/media/{uuid}.{extension}', requirements: ['path' => '.+'], methods: 'GET')]
    public function serveMedia(Request $request, string $uuid, string $extension): Response
    {
        $media = $this->mediaService->getMediaByUuid($uuid);

        if ($media === null) {
            throw new NotFoundHttpException('Media not found');
        }

        if ($media->getExtension() !== $extension) {
            throw new NotFoundHttpException('Media not found.');
        }

        if ($media->isPrivate()) {
            $isValid = $this->mediaService->isSignatureValid(
                $media,
                $request->query->get('expires'),
                $request->query->get('signature'),
            );

            if (!$isValid) {
                throw new AccessDeniedHttpException('Not authorized to access this media');
            }
        }

        $stream = $this->mediaService->getMediaStream($media);

        $headers = [
            'Content-Type' => $this->mediaService->getMimeType($media->getExtension()),
            'Content-Length' => $media->getSize(),
        ];

        if ($media->isPrivate()) {
            $headers['Cache-Control'] = 'private, no-store';
            $filename = str_replace(['/', '\\'], '_', $media->getOriginalName());
            $headers['Content-Disposition'] = HeaderUtils::makeDisposition(
                HeaderUtils::DISPOSITION_ATTACHMENT,
                $filename,
                (string)preg_replace('/[^\x20-\x7e]|%/', '_', $filename),
            );
            $headers['X-Robots-Tag'] = 'noindex';
        } else {
            $headers['Cache-Control'] = 'public, max-age=31536000';
        }

        return new StreamedResponse(function () use ($stream) {
            fpassthru($stream);
            fclose($stream);
        }, 200, $headers);
    }
}
