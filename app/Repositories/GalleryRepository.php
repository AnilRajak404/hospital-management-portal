<?php

namespace App\Repositories;

use App\Models\Gallery;
use Exception;
use Symfony\Component\HttpKernel\Exception\UnprocessableEntityHttpException;

/**
 * Class GalleryRepository
 */
class GalleryRepository extends BaseRepository
{
    /**
     * @var array
     */
    protected $fieldSearchable = [
        'name',
        'description',
    ];

    /**
     * Return searchable fields
     *
     * @return array
     */
    public function getFieldsSearchable()
    {
        return $this->fieldSearchable;
    }

    /**
     * Configure the Model
     **/
    public function model()
    {

        
        return Gallery::class;
    }

    /**
     * @param  array  $input
     * @return bool
     */
    public function store($input)
    {
        try {
            /**
             * @var Gallery $gallery
             */
            $gallery = $this->create($input);


            if (isset($input["profile"])) {
                $url=StoreDocumentsLogin($gallery,$input["profile"],"s3",Gallery::MEDIACOLLECTION,getLoggedInUser()->id);
            }

            // if (! empty($input['profile'])) {
            //     $fileExtension = getFileName('Gallery', $input['profile']);
            //     $gallery->addMedia($input['profile'])->usingFileName($fileExtension)->toMediaCollection(Gallery::PATH,
            //         config('app.media_disc'));
            // }
            

            return true;
        } catch (Exception $e) {
            throw new UnprocessableEntityHttpException($e->getMessage());
        }
    }

    /**
     * @param  array  $input
     * @param  int  $galleryId
     */
    public function updateGallery($input, $galleryId)
    {
        try {
            /**
             * @var Gallery $gallery
             */
            $gallery = $this->update($input, $galleryId);

           /* if (isset($input["profile"])) {
                $url=StoreDocumentsLogin($gallery,$input["profile"],"s3",Gallery::MEDIACOLLECTION,getLoggedInUser()->id);
            }
            */

            if (! empty($input['profile'])) {
                $gallery->clearMediaCollection(Gallery::PATH);
                $fileExtension = getFileName('Gallery', $input['profile']);
                $gallery->addMedia($input['profile'])->usingFileName($fileExtension)->toMediaCollection(Gallery::PATH,
                    config('app.media_disc'));
            }
            

        } catch (Exception $e) {
            throw new UnprocessableEntityHttpException($e->getMessage());
        }
    }

    /**
     * @param  Gallery  $gallery
     */
    public function deleteGallery(Gallery $gallery)
    {
        try {
            $gallery->clearMediaCollection(Gallery::PATH);
            $this->delete($gallery->id);
        } catch (Exception $e) {
            throw new UnprocessableEntityHttpException($e->getMessage());
        }
    }
}
