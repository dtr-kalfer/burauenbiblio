<?php
  /* This file is part of a copyrighted work; it is distributed with NO WARRANTY.
   * See the file COPYRIGHT.html for more details. --F.Tumulak
   */
namespace Thumbnail;

class Thumbnail extends \ConnectDB
{
    public function thumbnail_find(): array
    {
        try {

        // look for thumbnails
        $sql = "
          SELECT bibid, imgurl, url, type FROM images
        ";

        $results = $this->select($sql);

        $missingThumbs = [];

        foreach ($results as $row) {
                $bibid = $row['bibid'];
                $imgurl = $row['imgurl'];
                $url = $row['url'];
                $type = $row['type'];

                $filename = basename($url);
                $fullpath = '';
                $issue = [];

                // Resolve the expected on-disk path from the shared
                // OBIB_UPLOAD_DIR constant (both legacy rows such as
                // "../photos/4989.jpg" and bare names such as
                // "4989.jpg" are accepted). --F.Tumulak
                if (trim((string) $url) === '') {
                    $issue[] = 'Faulty URL';
                }
                $fullpath = \obibPhotoPath($url) ?? '';
                if ($fullpath === '') {
                    $fullpath = OBIB_UPLOAD_DIR . $filename;
                }

                // Does file exist?
                if ($fullpath === '' || !file_exists($fullpath)) {
                    $issue[] = 'Missing file';
                }

                // Add to report if any issue found
                if (!empty($issue)) {
                    $missingThumbs[] = [
                        'bibid' => $bibid,
                        'imgurl' => $imgurl,
                        'url' => $url,
                        'expected_path' => $fullpath,
                        'issues' => implode(', ', $issue),
                        'type' => $type,
                    ];
                }
            }

            return
            [
            'success' => true,
            'content' => $missingThumbs,
            'message' => '✅ Retrieved from: Biblio Records'
            ];

        } catch (\Exception $e) {
                $this->rollback();
                return [
                    'success' => false,
                    'content' => [],
                    'message' => "❌ Error: " . $e->getMessage()
                ];
        }
    }

    public function thumbnail_FailtoAdd()
    {
        try {
            $sql = "
                SELECT b.bibid
                FROM biblio b
                LEFT JOIN images i ON b.bibid = i.bibid
                WHERE i.bibid IS NULL
            ";

            // Use select() instead of selectOne()
            $results = $this->select($sql);

            return $results;

        } catch (\Exception $e) {
            return [];
        }
    }

}
