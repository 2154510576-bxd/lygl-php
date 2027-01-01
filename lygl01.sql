/*
Navicat MySQL Data Transfer

Source Server         : bxd
Source Server Version : 50612
Source Host           : localhost:3306
Source Database       : lygl01

Target Server Type    : MYSQL
Target Server Version : 50612
File Encoding         : 65001

Date: 2026-07-01 15:30:06
导入没显示要先创建Soource Database lugl01
*/

SET FOREIGN_KEY_CHECKS=0;

-- ----------------------------
-- Table structure for city
-- ----------------------------
DROP TABLE IF EXISTS `city`;
CREATE TABLE `city` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(50) NOT NULL,
  `status` tinyint(1) DEFAULT '1',
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=60 DEFAULT CHARSET=utf8mb4;

-- ----------------------------
-- Records of city
-- ----------------------------
INSERT INTO `city` VALUES ('1', '北京', '1');
INSERT INTO `city` VALUES ('2', '上海', '1');
INSERT INTO `city` VALUES ('3', '香港', '1');
INSERT INTO `city` VALUES ('5', '广州', '1');
INSERT INTO `city` VALUES ('6', '深圳', '1');
INSERT INTO `city` VALUES ('7', '珠海', '1');
INSERT INTO `city` VALUES ('8', '成都', '1');
INSERT INTO `city` VALUES ('11', '西安', '1');
INSERT INTO `city` VALUES ('15', '常州', '1');
INSERT INTO `city` VALUES ('33', '武汉', '1');
INSERT INTO `city` VALUES ('51', '安徽', '1');
INSERT INTO `city` VALUES ('52', '四川', '1');
INSERT INTO `city` VALUES ('53', '张家界', '1');
INSERT INTO `city` VALUES ('54', '山东', '1');
INSERT INTO `city` VALUES ('55', '陕西', '1');
INSERT INTO `city` VALUES ('56', '甘肃', '1');
INSERT INTO `city` VALUES ('57', '山西', '1');
INSERT INTO `city` VALUES ('58', '汕头', '1');

-- ----------------------------
-- Table structure for feedback
-- ----------------------------
DROP TABLE IF EXISTS `feedback`;
CREATE TABLE `feedback` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(50) DEFAULT '',
  `phone` varchar(20) DEFAULT '',
  `type` tinyint(1) DEFAULT '1',
  `content` text NOT NULL,
  `status` tinyint(1) DEFAULT '1',
  `create_time` int(11) DEFAULT '0',
  `update_time` int(11) DEFAULT '0',
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4;

-- ----------------------------
-- Records of feedback
-- ----------------------------
INSERT INTO `feedback` VALUES ('1', '腾讯游戏', '18928839314', '3', '/', '1', '1781292432', '1781292446');
INSERT INTO `feedback` VALUES ('2', 'LI', '18928839314', '1', 'YYY', '1', '1782887860', '1782887915');
INSERT INTO `feedback` VALUES ('3', 'LI', '18928839314', '2', 'lll', '1', '1782890725', '1782890962');

-- ----------------------------
-- Table structure for feedback_reply
-- ----------------------------
DROP TABLE IF EXISTS `feedback_reply`;
CREATE TABLE `feedback_reply` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `feedback_id` int(11) NOT NULL DEFAULT '0',
  `name` varchar(50) DEFAULT '',
  `content` text NOT NULL,
  `likes` int(11) DEFAULT '0',
  `create_time` int(11) DEFAULT '0',
  PRIMARY KEY (`id`),
  KEY `feedback_id` (`feedback_id`)
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4;

-- ----------------------------
-- Records of feedback_reply
-- ----------------------------
INSERT INTO `feedback_reply` VALUES ('1', '1', 'admin', '？？', '0', '1781292446');
INSERT INTO `feedback_reply` VALUES ('3', '2', 'admin', 'III', '0', '1782887915');
INSERT INTO `feedback_reply` VALUES ('5', '3', 'user1', 'HD', '0', '1782890962');

-- ----------------------------
-- Table structure for file
-- ----------------------------
DROP TABLE IF EXISTS `file`;
CREATE TABLE `file` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `filename` varchar(255) NOT NULL,
  `savepath` varchar(255) NOT NULL,
  `filetype` varchar(20) NOT NULL,
  `mid` int(11) NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=26 DEFAULT CHARSET=utf8mb4;

-- ----------------------------
-- Records of file
-- ----------------------------
INSERT INTO `file` VALUES ('1', '上海迪士尼乐园.jpg', './Uploads/2026-06-11/6a2a5bdf27eb6.jpg', 'image', '2');
INSERT INTO `file` VALUES ('2', '故宫博物院.jpg', './Uploads/2026-06-11/6a2a65435e498.jpg', 'image', '3');
INSERT INTO `file` VALUES ('3', '香港迪士尼乐园.jpg', './Uploads/2026-06-11/6a2a794d6a76a.jpg', 'image', '6');
INSERT INTO `file` VALUES ('4', '北京环球影城.jpg', './Uploads/2026-06-11/6a2acb0d2f80a.jpg', 'image', '7');
INSERT INTO `file` VALUES ('5', '珠海长隆海洋王国.jpg', './Uploads/2026-06-11/6a2acb2e80531.jpg', 'image', '8');
INSERT INTO `file` VALUES ('6', '广州长隆欢乐世界.jpg', './Uploads/2026-06-11/6a2acb5072e24.jpg', 'image', '9');
INSERT INTO `file` VALUES ('7', '广州长隆野生动物世界.jpg', './Uploads/2026-06-11/6a2acb764ed43.jpg', 'image', '10');
INSERT INTO `file` VALUES ('8', '常州中华恐龙园.jpg', './Uploads/2026-06-11/6a2acb9acbcf1.jpg', 'image', '11');
INSERT INTO `file` VALUES ('9', '北京欢乐谷.png', './Uploads/2026-06-11/6a2acbbad2dd3.png', 'image', '12');
INSERT INTO `file` VALUES ('10', '上海欢乐谷.jpg', './Uploads/2026-06-11/6a2acbd83d8d3.jpg', 'image', '13');
INSERT INTO `file` VALUES ('11', '深圳欢乐谷.jpg', './Uploads/2026-06-11/6a2acc0375fdc.jpg', 'image', '14');
INSERT INTO `file` VALUES ('12', '成都欢乐谷.jpg', './Uploads/2026-06-11/6a2acc1eea67e.jpg', 'image', '15');
INSERT INTO `file` VALUES ('13', '武汉欢乐谷.jpg', './Uploads/2026-06-11/6a2acc38be28f.jpg', 'image', '16');
INSERT INTO `file` VALUES ('14', '八达岭慕田峪长城.jpg', './Uploads/2026-06-11/6a2acd610fd6b.jpg', 'image', '17');
INSERT INTO `file` VALUES ('15', '颐和园.jpg', './Uploads/2026-06-11/6a2acd7976dc1.jpg', 'image', '18');
INSERT INTO `file` VALUES ('16', '天坛.jpg', './Uploads/2026-06-11/6a2acd9187087.jpg', 'image', '19');
INSERT INTO `file` VALUES ('17', '秦始皇兵马俑.jpg', './Uploads/2026-06-11/6a2acdaa408a6.jpg', 'image', '20');
INSERT INTO `file` VALUES ('18', '黄山.jpg', './Uploads/2026-06-11/6a2ace25bc890.jpg', 'image', '21');
INSERT INTO `file` VALUES ('19', '九寨沟.jpg', './Uploads/2026-06-11/6a2ace64b0184.jpg', 'image', '22');
INSERT INTO `file` VALUES ('20', '张家界武陵源.jpg', './Uploads/2026-06-11/6a2acec1c556b.jpg', 'image', '23');
INSERT INTO `file` VALUES ('21', '泰山.jpg', './Uploads/2026-06-11/6a2acf6eea02d.jpg', 'image', '24');
INSERT INTO `file` VALUES ('22', '华山.jpg', './Uploads/2026-06-11/6a2ad03c473be.jpg', 'image', '25');
INSERT INTO `file` VALUES ('23', '敦煌莫高窟.jpg', './Uploads/2026-06-11/6a2ad052ec798.jpg', 'image', '26');
INSERT INTO `file` VALUES ('24', '平遥古城.jpg', './Uploads/2026-06-11/6a2ad09a98f22.jpg', 'image', '27');

-- ----------------------------
-- Table structure for guide
-- ----------------------------
DROP TABLE IF EXISTS `guide`;
CREATE TABLE `guide` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `city_id` int(11) DEFAULT '0',
  `title` varchar(200) NOT NULL,
  `description` text,
  `content` text,
  `days` int(11) DEFAULT '1',
  `difficulty` varchar(20) DEFAULT '中等',
  `author` varchar(50) DEFAULT '',
  `hot` tinyint(1) DEFAULT '0',
  `views` int(11) DEFAULT '0',
  `likes` int(11) DEFAULT '0',
  `status` tinyint(1) DEFAULT '1',
  `create_time` int(11) DEFAULT '0',
  `update_time` int(11) DEFAULT '0',
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4;

-- ----------------------------
-- Records of guide
-- ----------------------------
INSERT INTO `guide` VALUES ('1', '1', '北京（3-4 天）', '核心行程安排：Day1 天安门广场→故宫博物院→景山公园→南锣鼓巷；Day2 八达岭长城→奥林匹克公园；Day3 颐和园→圆明园→清华北大；Day4 天坛公园→雍和宫→什刹海', '行程详情：Day1 上午天安门广场看升旗，参观故宫博物院（需提前预约）；傍晚景山公园俯瞰故宫全景；晚上南锣鼓巷。Day2 上午八达岭长城（建议乘坐缆车）；下午奥林匹克公园参观鸟巢、水立方；晚上看夜景。Day3 上午颐和园游览；下午圆明园西洋楼遗址；晚上五道口。Day4 上午天坛公园；下午雍和宫；晚上什刹海老北京涮羊肉。美食推荐：烤鸭（四季民福、大董）、涮羊肉（东来顺、聚宝源）、老北京小吃（炸酱面、卤煮火烧、爆肚、驴打滚）。贴士：热门景点提前预约；地铁下载亿通行 APP；住宿推荐二环内靠近地铁站。', '4', '中等', 'bxd', '1', '17', '2', '1', '1781293587', '1781293587');
INSERT INTO `guide` VALUES ('2', '2', '上海篇（3-4 天）', '核心行程安排：Day1 豫园→城隍庙→南京路步行街→外滩；Day2 上海迪士尼乐园；Day3 陆家嘴→田子坊→新天地；Day4 武康路→衡山路→思南路', '行程详情：Day1 上午豫园（江南古典园林）；中午城隍庙吃南翔小笼包；下午南京路步行街；晚上外滩灯光秀。Day2 全天上海迪士尼乐园（创极速光轮、七个小矮人矿山车、翱翔飞越地平线、加勒比海盗，晚上 21:15 烟花秀）。Day3 上午上海中心大厦；下午田子坊文艺街区；晚上新天地。Day4 上午武康路打卡武康大楼；下午衡山路、思南路。美食推荐：本帮菜（红烧肉、糖醋排骨、响油鳝糊）；小吃（生煎包、小笼包、葱油面、青团）。贴士：迪士尼建议工作日去；地铁下载 Metro 大都会 APP；住宿推荐人民广场、南京东路附近。', '4', '简单', 'bb', '0', '2', '1', '1', '1781293155', '1781294081');

-- ----------------------------
-- Table structure for message
-- ----------------------------
DROP TABLE IF EXISTS `message`;
CREATE TABLE `message` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `type` tinyint(1) DEFAULT '1',
  `content` text NOT NULL,
  `description` text,
  `city` int(11) DEFAULT '0',
  `hot` tinyint(1) DEFAULT '0',
  `status` tinyint(1) DEFAULT '1',
  `create_time` int(11) DEFAULT '0',
  `update_time` int(11) DEFAULT '0',
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=32 DEFAULT CHARSET=utf8mb4;

-- ----------------------------
-- Records of message
-- ----------------------------
INSERT INTO `message` VALUES ('2', '2', '上海迪士尼乐园', '迪士尼乐园', '2', '1', '1', '0', '0');
INSERT INTO `message` VALUES ('3', '1', '故宫博物院', '最大的古老博物院', '1', '1', '1', '0', '0');
INSERT INTO `message` VALUES ('6', '2', '香港迪士尼乐园', '香港迪士尼乐园信息', '3', '0', '1', '0', '0');
INSERT INTO `message` VALUES ('7', '2', '北京环球影城', '哈利波特魔法世界、变形金刚基地', '1', '0', '1', '0', '0');
INSERT INTO `message` VALUES ('8', '2', '珠海长隆海洋王国', '鲸鲨馆、烟花秀、海洋主题国内天花板', '7', '0', '1', '0', '0');
INSERT INTO `message` VALUES ('9', '2', '广州长隆欢乐世界', '垂直过山车、十环过山车', '5', '0', '1', '0', '0');
INSERT INTO `message` VALUES ('10', '2', '广州长隆野生动物世界', '国内稀有能看到考拉的动物园，可自驾游览', '5', '0', '1', '0', '0');
INSERT INTO `message` VALUES ('11', '2', '常州中华恐龙园', '全球最大恐龙主题乐园，穿越侏罗纪', '15', '0', '1', '0', '0');
INSERT INTO `message` VALUES ('12', '2', '北京欢乐谷', '七大主题区，50+游乐项目', '1', '0', '1', '0', '0');
INSERT INTO `message` VALUES ('13', '2', '上海欢乐谷', '谷木游龙过山车，华侨城旗下', '2', '0', '1', '0', '0');
INSERT INTO `message` VALUES ('14', '2', '深圳欢乐谷', '中国主题公园鼻祖之一', '6', '1', '1', '0', '0');
INSERT INTO `message` VALUES ('15', '2', '成都欢乐谷', '西部最大的欢乐谷', '8', '1', '1', '0', '0');
INSERT INTO `message` VALUES ('16', '2', '武汉欢乐谷', '极速飞车弹射过山车', '33', '0', '1', '0', '0');
INSERT INTO `message` VALUES ('17', '1', '八达岭慕田峪长城', '世界奇迹，不到长城非好汉', '1', '1', '1', '0', '0');
INSERT INTO `message` VALUES ('18', '1', '颐和园', '中国皇家园林巅峰之作', '1', '0', '1', '0', '0');
INSERT INTO `message` VALUES ('19', '1', '天坛', '明清皇帝祭天之所，祈年殿地标', '1', '0', '1', '0', '0');
INSERT INTO `message` VALUES ('20', '1', '秦始皇兵马俑', '世界第八大奇迹，地下军阵', '11', '1', '1', '0', '0');
INSERT INTO `message` VALUES ('21', '1', '黄山', '奇松、怪石、云海、温泉四绝', '51', '0', '1', '0', '0');
INSERT INTO `message` VALUES ('22', '1', '九寨沟', '九寨归来不看水，彩林海子童话世界', '52', '0', '1', '0', '0');
INSERT INTO `message` VALUES ('23', '1', '张家界武陵源', '《阿凡达》悬浮山原型', '53', '0', '1', '0', '0');
INSERT INTO `message` VALUES ('24', '1', '泰山', '五岳之首，历代帝王封禅之地', '54', '0', '1', '0', '0');
INSERT INTO `message` VALUES ('25', '1', '华山', '奇险天下第一山，长空栈道', '55', '0', '1', '0', '0');
INSERT INTO `message` VALUES ('26', '1', '敦煌莫高窟', '丝绸之路壁画艺术宝库', '56', '0', '1', '0', '0');
INSERT INTO `message` VALUES ('27', '1', '平遥古城', '中国保存最完好的四大古城之一', '57', '0', '1', '0', '0');
INSERT INTO `message` VALUES ('28', '1', '天坛', '1', '1', '0', '1', '0', '0');
INSERT INTO `message` VALUES ('29', '1', '天坛', '1', '1', '0', '1', '0', '0');
INSERT INTO `message` VALUES ('30', '1', '1', '1', '1', '0', '1', '0', '0');

-- ----------------------------
-- Table structure for user
-- ----------------------------
DROP TABLE IF EXISTS `user`;
CREATE TABLE `user` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `username` varchar(50) NOT NULL,
  `password` varchar(100) NOT NULL,
  `role` tinyint(1) DEFAULT '0',
  `create_time` int(11) DEFAULT '0',
  PRIMARY KEY (`id`),
  UNIQUE KEY `username` (`username`)
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4;

-- ----------------------------
-- Records of user
-- ----------------------------
INSERT INTO `user` VALUES ('1', 'admin', 'a2a2a23df79fd44c3b82135dc5ece99d', '1', '1609459200');
INSERT INTO `user` VALUES ('2', 'user1', 'a2a2a23df79fd44c3b82135dc5ece99d', '1', '1609459200');
INSERT INTO `user` VALUES ('3', 'test', 'a2a2a23df79fd44c3b82135dc5ece99d', '2', '0');
