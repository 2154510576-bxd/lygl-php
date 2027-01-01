<?php
namespace Admin\Model;
use Think\Model;

class FileModel extends Model {
    public function uploadFile($fileField = 'file') {
        $upload = new \Think\Upload();
        $upload->maxSize = 20971520;
        $upload->exts = ['jpg','jpeg','png','mp3','mp4'];
        $upload->rootPath = './Uploads/';
        $info = $upload->uploadOne($_FILES[$fileField]);
        if(!$info) {
            $this->error = $upload->getError();
            return false;
        }
        return $info;
    }

    public function addFile($fileInfo, $mid) {
        $data = [
            'filename' => $fileInfo['name'],
            'savepath' => './Uploads/'.$fileInfo['savepath'].$fileInfo['savename'],
            'filetype' => strstr($fileInfo['type'], '/', true),
            'mid'      => $mid
        ];
        return $this->add($data);
    }

    public function delFile($fileId = null, $mid = null) {
        if(empty($mid)) {
            $this->error = '缺少关联ID';
            return false;
        }
        $map = ['mid' => $mid];
        if($fileId) $map['id'] = $fileId;
        $files = $this->where($map)->select();
        foreach($files as $f) {
            if(file_exists($f['savepath'])) @unlink($f['savepath']);
        }
        return $this->where($map)->delete();
    }
}