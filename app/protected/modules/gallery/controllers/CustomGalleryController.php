<?php

/**
 * @link https://www.humhub.org/
 * @copyright Copyright (c) 2015 HumHub GmbH & Co. KG
 * @license https://www.humhub.com/licences
 */

namespace humhub\modules\gallery\controllers;

use humhub\debug\RDebug;
use humhub\modules\file\libs\FileHelper;
use humhub\modules\gallery\helpers\Url;
use humhub\modules\gallery\models\BaseGallery;
use humhub\modules\gallery\models\CustomGallery;
use humhub\modules\gallery\models\forms\GalleryEditForm;
use humhub\modules\gallery\models\Media;
use humhub\modules\gallery\permissions\WriteAccess;
use Yii;
use yii\base\Exception;
use yii\web\BadRequestHttpException;
use yii\web\ForbiddenHttpException;
use yii\web\HttpException;
use yii\web\NotFoundHttpException;
use yii\web\Response;
use yii\web\UploadedFile;

/**
 * Description of a Custom Gallery Controller for the gallery module.
 *
 * @package humhub.modules.gallery.controllers
 * @since 1.0
 * @author Sebastian Stumpf
 */
class CustomGalleryController extends BaseController
{
    /**
     * @var CustomGallery
     */
    private $gallery;

    /**
     * @inheritDoc
     */
    protected function getPaginationQuery()
    {
        return $this->getGallery()->mediaListQuery()->contentContainer($this->contentContainer)->readable();
    }

    /**
     * @inheritDoc
     */
    protected function renderGallery($items)
    {
        $gallery = $this->getGallery();

        if (!$gallery->content->canView()) {
            throw new ForbiddenHttpException();
        }

        return $this->render("gallery_view", [
            'gallery' => $gallery,
            'media' => $items,
            'container' => $this->contentContainer,
            'showMore' => !$this->isLastPage() ? Url::toShowMoreMedia($this->contentContainer, $gallery->id) : false,
        ]);
    }

    /**
     * Searches for gallery with given id related to this container.
     * @param $gid
     * @return CustomGallery
     * @throws NotFoundHttpException
     * @throws Exception
     */
    protected function getGallery()
    {
        if ($this->gallery) {
            return $this->gallery;
        }

        $gid = Yii::$app->request->get('gid');

        if (!$gid) {
            throw new BadRequestHttpException();
        }

        $this->gallery = CustomGallery::find()->contentContainer($this->contentContainer)->where(['gallery_gallery.id' => $gid])->one();

        if (!$this->gallery || $this->gallery->content->getStateService()->isDeleted()) {
            throw new NotFoundHttpException();
        }

        return $this->gallery;
    }

    /**
     * Edit/Create new custom gallery
     *
     * @param null|int $gid
     * @throws \Throwable
     * @return Response|string
     */
    public function actionEdit($gid = null)
    {
        if (!$gid && !$this->contentContainer->can(WriteAccess::class)) {
            throw new ForbiddenHttpException();
        }

        $gallery = $gid ? $this->getGallery() : null;

        if ($gallery && !$gallery->content->canEdit()) {
            throw new ForbiddenHttpException();
        }

        $form = new GalleryEditForm(['contentContainer' => $this->contentContainer, 'instance' => $gallery]);
        if ($form->load(Yii::$app->request->post()) && $form->save()) {
            $this->view->saved();
            return $this->htmlRedirect(Url::toCustomGallery($this->contentContainer, $form->instance->id));
        }

        return $this->renderPartial('modal_gallery_edit', [
            'galleryForm' => $form,
            'contentContainer' => $this->contentContainer,
            'sortByCreated' => $this->getSettings()->sortByCreated,
            'createdAt' => isset($this->gallery) ? $this->gallery->getCreatedAt() : null,
        ]);
    }

    /**
     * Action to delete an item.
     *
     * @return string the rendered view.
     * @throws HttpException
     */
    public function actionDelete($gid)
    {
        $this->forcePostRequest();

        $gallery = CustomGallery::findOne(['id' => $gid]);

        if (!$gallery) {
            throw new NotFoundHttpException();
        }

        if (!$gallery->content->canEdit()) {
            throw new ForbiddenHttpException();
        }

        if ($gallery->delete()) {
            $this->view->success(Yii::t('GalleryModule.base', 'Deleted'));
        } else {
            $this->view->error(Yii::t('GalleryModule.base', 'Item could not be deleted!'));
        }

        return $this->htmlRedirect(Url::toGalleryOverview($this->contentContainer));
    }

    public function actionUpload()
    {
        $gallery = $this->getGallery();

        if (!$gallery->content->canEdit()) {
            throw new HttpException(404);
        }

        $errors = false;
        $files = [];
        foreach (UploadedFile::getInstancesByName('files') as $cFile) {
            $result = $this->handleMediaUpload($gallery, $cFile);
            $errors |= $result['error'];
            $files[] = $result;
        }

        return $this->asJson(['files' => $files]);
    }

    /**
     * Handles the file upload for a particular UploadedFile
     */
    protected function handleMediaUpload(BaseGallery $gallery, UploadedFile $cfile)
    {
        $media = new Media(['gallery' => $gallery]);
        $mediaUpload = $media->handleUpload($cfile);

        if ($mediaUpload->hasErrors()) {
            return [
                'name' => $mediaUpload->file_name,
                'error' => true,
                'errors' => implode(', ', $mediaUpload->getErrorSummary(true)),
            ];
        }

        $result = FileHelper::getFileInfos($mediaUpload);
        $result['error'] = false;

        return $result;
    }



    /**
     * Download all or selected photos from this gallery as a full-quality .zip archive.
     */
    public function actionDownloadZip($gid, $ids = '')
    {
        $gallery = $this->getGallery();
        if (!$gallery->content->canView()) {
            throw new ForbiddenHttpException();
        }
        if (!class_exists(\ZipArchive::class)) {
            throw new HttpException(500, 'Extensão ZipArchive não disponível no servidor.');
        }

        $query = $gallery->mediaListQuery()->contentContainer($this->contentContainer)->readable();
        $idList = array_values(array_filter(array_map('intval', explode(',', (string)$ids))));
        if (!empty($idList)) {
            $query->andWhere(['gallery_media.id' => $idList]);
        }
        $items = $query->all();
        if (empty($items)) {
            throw new NotFoundHttpException('Nenhuma foto encontrada para baixar.');
        }

        $tmpFile = tempnam(sys_get_temp_dir(), 'galzip_');
        $zip = new \ZipArchive();
        if ($zip->open($tmpFile, \ZipArchive::CREATE | \ZipArchive::OVERWRITE) !== true) {
            @unlink($tmpFile);
            throw new HttpException(500, 'Não foi possível criar o arquivo ZIP.');
        }

        $usedNames = [];
        $added = 0;
        foreach ($items as $media) {
            $baseFile = $media->baseFile;
            if (!$baseFile || !$baseFile->store || !$baseFile->store->has()) {
                continue;
            }
            $name = preg_replace('/[^\w.\- ()]/u', '_', (string)($baseFile->file_name ?: ('foto_' . $media->id . '.jpg')));
            if (isset($usedNames[$name])) {
                $usedNames[$name]++;
                $ext = pathinfo($name, PATHINFO_EXTENSION);
                $base = pathinfo($name, PATHINFO_FILENAME);
                $name = $base . '_' . $usedNames[$name] . ($ext !== '' ? ('.' . $ext) : '');
            } else {
                $usedNames[$name] = 1;
            }
            try {
                if ($zip->addFromString($name, $baseFile->store->getContent())) {
                    $added++;
                }
            } catch (\Throwable $e) {
            }
        }
        $zip->close();

        if ($added === 0 || !is_file($tmpFile)) {
            @unlink($tmpFile);
            throw new NotFoundHttpException('Nenhum arquivo físico encontrado para compactar.');
        }

        $slug = preg_replace('/[^a-zA-Z0-9_\-]+/', '_', (string)$gallery->title) ?: ('album_' . $gallery->id);
        $downloadName = $slug . '.zip';

        $response = Yii::$app->response;
        $response->sendFile($tmpFile, $downloadName, ['mimeType' => 'application/zip']);
        $response->on(Response::EVENT_AFTER_SEND, static function () use ($tmpFile) {
            @unlink($tmpFile);
        });
        return $response;
    }

    /**
     * Delete multiple selected photos at once.
     */
    public function actionBatchDelete($gid)
    {
        $this->forcePostRequest();
        $gallery = $this->getGallery();
        if (!$gallery->content->canEdit()) {
            throw new ForbiddenHttpException();
        }

        $rawIds = Yii::$app->request->post('ids', []);
        if (is_string($rawIds)) {
            $rawIds = explode(',', $rawIds);
        }
        $idList = array_values(array_filter(array_map('intval', (array)$rawIds)));
        $deleted = 0;

        if (!empty($idList)) {
            $items = $gallery->mediaListQuery()
                ->contentContainer($this->contentContainer)
                ->andWhere(['gallery_media.id' => $idList])
                ->all();
            foreach ($items as $media) {
                if ($media->content->canEdit() && $media->delete()) {
                    $deleted++;
                }
            }
        }

        return $this->asJson(['ok' => true, 'deleted' => $deleted]);
    }

    /**
     * Save a specific photo as the custom cover for this album.
     */
    public function actionSetCover($gid, $mediaId)
    {
        $this->forcePostRequest();
        $gallery = $this->getGallery();
        if (!$gallery->content->canEdit()) {
            throw new ForbiddenHttpException();
        }

        $media = $gallery->mediaListQuery()
            ->contentContainer($this->contentContainer)
            ->andWhere(['gallery_media.id' => (int)$mediaId])
            ->one();
        if ($media === null) {
            throw new NotFoundHttpException('Foto não encontrada neste álbum.');
        }

        Yii::$app->getModule('gallery')->settings->set('cover_media_' . $gallery->id, (int)$media->id);

        if (Yii::$app->request->isAjax) {
            return $this->asJson(['ok' => true, 'coverUrl' => (string)$media->getFileUrl()]);
        }

        $this->view->success('Capa do álbum atualizada!');
        return $this->redirect(Url::toCustomGallery($this->contentContainer, $gallery->id));
    }

    /**
     * @param null $openGalleryId
     * @return CustomGallery
     */
    protected function getOpenGallery($gid = null)
    {
        $id = $gid == null ? Yii::$app->request->get('gid') : $gid;

        if (!$id) {
            throw new HttpException(404);
        }

        return CustomGallery::findOne(['id' => $id]);
    }
}
