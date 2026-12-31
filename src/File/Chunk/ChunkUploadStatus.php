<?php

declare(strict_types=1);

namespace Pastell\File\Chunk;

use Symfony\Component\HttpFoundation\Response;

enum ChunkUploadStatus
{
    case CHUNK_MISSING;
    case CHUNK_INVALID;
    case CHUNK_RECEIVED;
    case FILE_COMPLETE;

    public function getHttpStatusCode(): int
    {
        return match ($this) {
            self::CHUNK_MISSING => Response::HTTP_NO_CONTENT,
            self::CHUNK_INVALID => Response::HTTP_BAD_REQUEST,
            self::CHUNK_RECEIVED, self::FILE_COMPLETE => Response::HTTP_OK,
        };
    }
}
