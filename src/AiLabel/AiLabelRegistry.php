<?php

declare(strict_types=1);

namespace VHUG\ContaoAiLabel\AiLabel;

use Contao\CoreBundle\Framework\ContaoFramework;
use Contao\FilesModel;
use Contao\StringUtil;
use Contao\Validator;
use Symfony\Component\Filesystem\Path;

class AiLabelRegistry
{
    /**
     * @var array<string, AiLabel|null>
     */
    private array $cache = [];

    public function __construct(
        private readonly ContaoFramework $framework,
        private readonly string $projectDir,
        private readonly string $uploadPath,
    ) {
    }

    /**
     * @param mixed $file UUID (binary or ASCII), tl_files ID, path or URL of a file
     */
    public function find(mixed $file): AiLabel|null
    {
        if ($file instanceof FilesModel) {
            return AiLabel::fromRow($file->aiLabel, $file->aiLabelStyle);
        }

        if (!\is_string($file) && !\is_int($file)) {
            return null;
        }

        $file = (string) $file;

        if ('' === $file) {
            return null;
        }

        $this->framework->initialize();

        if (Validator::isBinaryUuid($file)) {
            $file = StringUtil::binToUuid($file);
        }

        if (Validator::isStringUuid($file) || is_numeric($file)) {
            if (!\array_key_exists($file, $this->cache)) {
                $model = Validator::isStringUuid($file) ? FilesModel::findByUuid($file) : FilesModel::findById((int) $file);
                $this->cache[$file] = $model ? AiLabel::fromRow($model->aiLabel, $model->aiLabelStyle) : null;
            }

            return $this->cache[$file];
        }

        if (null === ($path = $this->normalizePath($file))) {
            return null;
        }

        return $this->findByPaths([$path])[$path] ?? null;
    }

    /**
     * @param list<string> $paths paths or URLs, e.g. from src attributes
     *
     * @return array<string, AiLabel> labelled files only, keyed by the normalized path
     */
    public function findByPaths(array $paths): array
    {
        $paths = array_values(array_unique(array_filter(array_map($this->normalizePath(...), $paths))));
        $missing = array_values(array_filter($paths, fn (string $path): bool => !\array_key_exists($path, $this->cache)));

        if ($missing) {
            $this->framework->initialize();

            foreach ($missing as $path) {
                $this->cache[$path] = null;
            }

            foreach (FilesModel::findMultipleByPaths($missing) ?? [] as $model) {
                $this->cache[$model->path] = AiLabel::fromRow($model->aiLabel, $model->aiLabelStyle);
            }
        }

        $labels = [];

        foreach ($paths as $path) {
            if ($this->cache[$path] ?? null) {
                $labels[$path] = $this->cache[$path];
            }
        }

        return $labels;
    }

    /**
     * Turns a path, file system path or (static) URL into the tl_files path, e.g.
     * "https://cdn.example.com/files/video%20a.mp4?v=1" into "files/video a.mp4".
     */
    public function normalizePath(string $file): string|null
    {
        $file = html_entity_decode($file, ENT_QUOTES | ENT_HTML5);

        if (Path::isAbsolute($file) && Path::isBasePath($this->projectDir, $file)) {
            $file = Path::makeRelative($file, $this->projectDir);
        } else {
            $file = rawurldecode((string) parse_url($file, PHP_URL_PATH));
        }

        $file = str_replace('\\', '/', $file);
        $prefix = trim($this->uploadPath, '/').'/';

        if (str_starts_with(ltrim($file, '/'), $prefix)) {
            return ltrim($file, '/');
        }

        // Base path or static URL in front of the upload path
        if (false !== ($pos = strpos($file, '/'.$prefix))) {
            return substr($file, $pos + 1);
        }

        return null;
    }
}
