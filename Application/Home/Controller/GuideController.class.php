<?php
namespace Home\Controller;
use Think\Controller;

class GuideController extends Controller {
    public function index() {
        $city_id = I('city_id', 0, 'intval');
        $sort = I('sort', 'views');
        $pageSize = I('pageSize', 9, 'intval');

        $guideModel = D('Guide');
        $cityModel = M('City');

        $res = $guideModel->getList($city_id, $sort, $pageSize);

        $likedIds = session('guide_liked') ?: [];
        foreach ($res['list'] as &$item) {
            $item['liked'] = in_array($item['id'], $likedIds) ? 1 : 0;
        }
        unset($item);

        $this->assign('data', $res['list']);
        $this->assign('pageHtml', $res['pageHtml']);
        $this->assign('cities', $cityModel->where(['status' => 1])->select() ?: []);
        $this->assign('city_id', $city_id);
        $this->assign('sort', $sort);
        $this->display();
    }

    public function detail() {
        $id = I('id', 0, 'intval');
        if (!$id) {
            $this->error('攻略不存在');
        }

        $guideModel = D('Guide');
        $data = $guideModel->getDetail($id);
        if (!$data) {
            $this->error('攻略不存在');
        }

        // 检测当前用户是否已点赞
        $likedIds = session('guide_liked') ?: [];
        $data['liked'] = in_array($id, $likedIds) ? 1 : 0;

        $this->assign('data', $data);
        $this->display();
    }

    public function like() {
        $id = I('id', 0, 'intval');
        if ($id <= 0) {
            $this->error('参数错误');
        }

        $guideModel = M('Guide');
        $guide = $guideModel->find($id);
        if (!$guide) {
            $this->error('攻略不存在');
        }

        $likedIds = session('guide_liked') ?: [];
        if (!in_array($id, $likedIds)) {
            $guideModel->where(['id' => $id])->setInc('likes', 1);
            $likedIds[] = $id;
            session('guide_liked', $likedIds);
        }

        // 根据来源决定跳转：详情页点赞后回到详情页，列表页点赞后留在列表页
        $from = I('from', 'index');
        if ($from === 'detail') {
            $this->redirect('Home/Guide/detail', ['id' => $id]);
        } else {
            $this->redirect('Home/Guide/index', ['city_id' => I('city_id', 0, 'intval'), 'sort' => I('sort', 'views')]);
        }
    }
}
