<?php
/**
 * 命名空间：Home\Controller
 * 该控制器位于 Home 模块（前台）的 Controller 目录下
 * 负责前台首页和搜索功能的展示
 */
namespace Home\Controller;

/**
 * 引入 ThinkPHP 框架的核心控制器类，以便继承其方法
 */
use Think\Controller;

/**
 * Class IndexController
 * 前台首页控制器，处理首页展示和全局搜索功能
 */
class IndexController extends Controller {

    /**
     * 首页动作（Action）
     * 功能：展示热门景点、精选攻略、城市列表等数据，并渲染首页模板
     *
     * @return void
     */
    public function index() {
        /**
         * 实例化各个模型（用于操作对应的数据表）
         * D 方法实例化自定义模型类（如果有），M 方法实例化基础模型类
         * @var \Home\Model\GuideModel $guideModel  攻略模型
         * @var \Think\Model            $cityModel  城市模型（基础模型）
         * @var \Think\Model            $messageModel 景点/消息模型（基础模型，这里 message 表存储景点信息）
         * @var \Think\Model            $fileModel  文件模型（基础模型）
         */
        $guideModel = D('Guide');
        $cityModel = M('City');
        $messageModel = M('Message');
        $fileModel = M('File');

        /**
         * 查询热门景点（hot = 1 且 status = 1）
         * 关联城市表获取城市名称，限制返回 6 条
         * @var array $hotScenic 热门景点列表
         */
        $hotScenic = $messageModel->where(['message.status' => 1, 'message.hot' => 1])
                            ->join('left join city on message.city = city.id')
                            ->field('message.*, city.name as city_name')
                            ->limit(6)
                            ->select();

        /**
         * 遍历热门景点列表，为每个景点获取封面图片 URL
         * 并处理城市名称为空的情况，同时将 content 字段赋值给 name（用于展示）
         * 注意：使用 & 引用传递，直接修改原数组元素
         */
        foreach ($hotScenic as &$vo) {
            /**
             * 根据当前景点的 ID（mid 为景点 ID）查询文件表中关联的封面图片（取第一条）
             * @var array|false $file
             */
            $file = $fileModel->where(['mid' => $vo['id']])->find();

            /**
             * 如果存在封面文件，则调用 get_file_url 函数生成可访问的 URL
             * 否则设为空字符串
             * @var string $vo['cover_img']
             */
            $vo['cover_img'] = $file ? get_file_url($file['savepath']) : '';

            /**
             * 将 content（景点详细介绍）字段赋值给 name，用于前台显示名称（可能因为业务需要）
             * @var string $vo['name']
             */
            $vo['name'] = $vo['content'];

            /**
             * 如果城市名称为空（可能关联不到城市），设置为 '未知城市'
             */
            if (empty($vo['city_name'])) {
                $vo['city_name'] = '未知城市';
            }
        }
        // 解除引用，防止后续意外修改
        unset($vo);

        /**
         * 将热门景点数据分配到模板，变量名为 hotScenic
         */
        $this->assign('hotScenic', $hotScenic);

        /**
         * 获取精选攻略列表（调用 Guide 模型的 getFeaturedList 方法）
         * 参数 6 表示获取 6 条
         * 分配到模板变量 featuredGuide
         */
        $this->assign('featuredGuide', $guideModel->getFeaturedList(6));

        /**
         * 获取所有状态为 1（启用）的城市列表
         * 若查询结果为空，则使用空数组
         * 分配到模板变量 cities
         */
        $this->assign('cities', $cityModel->where(['status' => 1])->select() ?: []);

        /**
         * 渲染首页模板（默认对应 Index/index.html）
         */
        $this->display();
    }

    /**
     * 搜索动作（Action）
     * 功能：根据关键词搜索景点（message 表）和攻略（guide 表），展示搜索结果
     * 若关键词为空，则重定向到首页
     *
     * @return void
     */
    public function search() {
        /**
         * 获取 GET 参数 keyword，并进行 trim 处理
         * 若未传参则默认为空字符串
         * @var string $keyword
         */
        $keyword = I('keyword', '', 'trim');

        /**
         * 若关键词为空，则重定向到前台首页（Home/Index/index）
         */
        if (empty($keyword)) {
            $this->redirect('Home/Index/index');
        }

        /**
         * 实例化所需的模型
         * @var \Think\Model            $messageModel 景点模型
         * @var \Home\Model\GuideModel  $guideModel   攻略模型（自定义）
         * @var \Think\Model            $fileModel    文件模型
         */
        $messageModel = M('Message');
        $guideModel = D('Guide');
        $fileModel = M('File');

        /**
         * 构建景点搜索条件：content 字段模糊匹配关键词，且 status = 1（已发布）
         * @var array $mapScenic
         */
        $mapScenic = [
            'message.content' => ['like', '%' . $keyword . '%'],
            'message.status'  => 1
        ];

        /**
         * 构建攻略搜索条件：title 字段模糊匹配关键词，且 status = 1
         * @var array $mapGuide
         */
        $mapGuide = [
            'title' => ['like', '%' . $keyword . '%'],
            'status' => 1
        ];

        /**
         * 执行景点搜索查询，关联城市表获取城市名称
         * 按热度降序、ID 降序排列，限制返回 6 条
         * @var array $scenicList 景点搜索结果列表
         */
        $scenicList = $messageModel->where($mapScenic)
                            ->join('left join city on message.city = city.id')
                            ->field('message.*, city.name as city_name')
                            ->order('message.hot desc, message.id desc')
                            ->limit(6)
                            ->select();

        /**
         * 遍历景点搜索结果，处理封面图片 URL 和城市名称
         * 逻辑与首页相似
         */
        foreach ($scenicList as &$vo) {
            /**
             * 获取关联的封面图片（第一条）
             * @var array|false $file
             */
            $file = $fileModel->where(['mid' => $vo['id']])->find();

            /**
             * 生成封面图片可访问 URL
             * @var string $vo['cover_img']
             */
            $vo['cover_img'] = $file ? get_file_url($file['savepath']) : '';

            /**
             * 将 content 赋值给 name（展示用）
             * @var string $vo['name']
             */
            $vo['name'] = $vo['content'];

            /**
             * 若城市名称为空，设为 '未知城市'
             */
            if (empty($vo['city_name'])) {
                $vo['city_name'] = '未知城市';
            }
        }
        unset($vo); // 解除引用

        /**
         * 执行攻略搜索，限制返回 6 条
         * @var array $guideList
         */
        $guideList = $guideModel->where($mapGuide)->limit(6)->select();

        /**
         * 将搜索结果分配到模板
         */
        $this->assign('keyword', $keyword);        // 关键词，用于回显
        $this->assign('scenicList', $scenicList ?: []); // 景点列表（若无结果则为空数组）
        $this->assign('guideList', $guideList ?: []);   // 攻略列表（若无结果则为空数组）

        /**
         * 渲染搜索模板（对应 Index/search.html）
         */
        $this->display('search');
    }
}