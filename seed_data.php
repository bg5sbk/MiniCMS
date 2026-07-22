<?php
/**
 * MiniCMS Rynox 主题测试数据填充脚本
 * 
 * 使用方法：
 * 1. 将此文件上传到网站根目录
 * 2. 在浏览器访问：http://您的域名/seed_data.php
 * 3. 等待执行完成，看到成功提示
 * 4. **重要：立即删除此文件**以保安全
 * 
 * 本脚本将填充：
 * - 全局设置 (Logo, 社交链接, 联系信息)
 * - Hero 轮播图 (3张)
 * - 服务项目 (6个)
 * - 团队成员 (4人)
 * - 项目案例 (6个)
 * - 导航菜单
 * - 博客文章 (5篇)
 * - 关于公司简介
 */

// 引入核心文件
require_once 'bootstrap.php';

use Core\Config;
use Core\OptionManager;
use Core\PostManager;
use Core\MenuManager;
use Core\FormHandler;

// 防止超时
set_time_limit(300);

// 检查是否已安装
if (!file_exists('mc-files/database.sqlite')) {
    die('错误：数据库未初始化。请先运行 install.php');
}

// 获取单例实例
$options = OptionManager::getInstance();
$posts = PostManager::getInstance();
$menu = MenuManager::getInstance();
$db = Config::getDB();

echo "<h1>🚀 MiniCMS Rynox 测试数据填充中...</h1>";
echo "<pre>";

try {
    // 开始事务
    $db->beginTransaction();
    echo "✅ 事务开始\n";

    // ==========================================
    // 1. 清除旧数据 (可选，如需保留请注释掉)
    // ==========================================
    echo "🗑️  清理旧数据...\n";
    $db->exec("DELETE FROM form_submissions");
    $db->exec("DELETE FROM menu_items");
    $db->exec("DELETE FROM menus");
    $db->exec("DELETE FROM posts WHERE post_type IN ('service', 'team', 'project')");
    $db->exec("DELETE FROM posts WHERE post_type = 'post'");
    $db->exec("DELETE FROM options WHERE option_key != 'admin_user' AND option_key != 'admin_password'");
    echo "   清理完成\n\n";

    // ==========================================
    // 2. 全局设置 (Options)
    // ==========================================
    echo "⚙️  写入全局设置...\n";
    
    $siteOptions = [
        'site_title' => 'Rynox 企业演示站',
        'site_tagline' => '创新引领未来，专业成就卓越',
        'site_logo' => 'https://validthemes.net/site-template/rynox/assets/images/logo-black.png',
        'site_logo_white' => 'https://validthemes.net/site-template/rynox/assets/images/logo-white.png',
        'site_favicon' => '',
        'footer_text' => '© 2024 Rynox Demo. All Rights Reserved. Powered by MiniCMS',
        'contact_email' => 'info@rynox-demo.com',
        'contact_phone' => '+86 123 4567 8900',
        'contact_address' => '上海市浦东新区科技大道 888 号创新大厦',
        'social_facebook' => 'https://facebook.com',
        'social_twitter' => 'https://twitter.com',
        'social_linkedin' => 'https://linkedin.com',
        'social_instagram' => 'https://instagram.com',
        'social_github' => 'https://github.com',
        'hero_title_1' => '创新解决方案',
        'hero_subtitle_1' => '为您的业务提供全方位技术支持',
        'hero_image_1' => 'https://images.unsplash.com/photo-1497366216548-37526070297c?auto=format&fit=crop&w=1920&q=80',
        'hero_title_2' => '专业团队服务',
        'hero_subtitle_2' => '十年行业经验，值得信赖的合作伙伴',
        'hero_image_2' => 'https://images.unsplash.com/photo-1522071820081-009f0129c71c?auto=format&fit=crop&w=1920&q=80',
        'hero_title_3' => '全球化视野',
        'hero_subtitle_3' => '服务全球客户，创造无限可能',
        'hero_image_3' => 'https://images.unsplash.com/photo-1486406146926-c627a92ad1ab?auto=format&fit=crop&w=1920&q=80',
        'about_title' => '关于我们',
        'about_content' => '<p>Rynox 是一家领先的科技创新公司，专注于为企业提供全方位的数字化解决方案。我们拥有一支经验丰富的专业团队，致力于通过创新技术帮助客户实现业务增长。</p><p>自成立以来，我们已成功服务超过 500 家企业客户，涵盖金融、医疗、教育、零售等多个行业。我们的使命是通过技术创新，让商业更简单、更高效。</p>',
        'about_stat_1_label' => '成功案例',
        'about_stat_1_value' => '500+',
        'about_stat_2_label' => '专业团队',
        'about_stat_2_value' => '50+',
        'about_stat_3_label' => '行业经验',
        'about_stat_3_value' => '10 年',
        'about_stat_4_label' => '客户满意度',
        'about_stat_4_value' => '99%',
    ];

    foreach ($siteOptions as $key => $value) {
        $options->update($key, $value);
        echo "   ✓ {$key}\n";
    }
    echo "   全局设置完成\n\n";

    // ==========================================
    // 3. 服务项目 (Services)
    // ==========================================
    echo "💼  创建服务项目...\n";
    
    $services = [
        [
            'title' => '技术咨询',
            'icon' => 'fa-lightbulb',
            'description' => '提供专业的技术咨询服务，帮助企业制定数字化转型战略，优化业务流程，提升运营效率。',
            'sort_order' => 1
        ],
        [
            'title' => '软件开发',
            'icon' => 'fa-code',
            'description' => '定制化软件开发服务，从需求分析到系统上线，提供全生命周期管理，确保项目高质量交付。',
            'sort_order' => 2
        ],
        [
            'title' => '云计算服务',
            'icon' => 'fa-cloud',
            'description' => '基于主流云平台的解决方案设计、迁移和管理服务，帮助企业实现弹性扩展和成本优化。',
            'sort_order' => 3
        ],
        [
            'title' => '数据分析',
            'icon' => 'fa-chart-line',
            'description' => '大数据分析服务，挖掘数据价值，提供商业智能报告，助力企业做出数据驱动的科学决策。',
            'sort_order' => 4
        ],
        [
            'title' => '网络安全',
            'icon' => 'fa-shield-alt',
            'description' => '全面的网络安全解决方案，包括安全评估、渗透测试、应急响应等，保护企业数字资产安全。',
            'sort_order' => 5
        ],
        [
            'title' => '移动应用',
            'icon' => 'fa-mobile-alt',
            'description' => 'iOS 和 Android 移动应用开发，提供原生和跨平台解决方案，打造流畅的用户体验。',
            'sort_order' => 6
        ]
    ];

    foreach ($services as $service) {
        $posts->createPost([
            'title' => $service['title'],
            'content' => $service['description'],
            'post_type' => 'service',
            'status' => 'publish',
            'thumbnail' => '', // 可使用图标代替
            'meta_description' => substr($service['description'], 0, 150),
            'custom_fields' => json_encode(['icon' => $service['icon']]),
            'sort_order' => $service['sort_order']
        ]);
        echo "   ✓ 创建服务：{$service['title']}\n";
    }
    echo "   服务项目完成\n\n";

    // ==========================================
    // 4. 团队成员 (Team)
    // ==========================================
    echo "👥  创建团队成员...\n";
    
    $teamMembers = [
        [
            'title' => '张伟',
            'role' => '首席执行官 (CEO)',
            'image' => 'https://images.unsplash.com/photo-1560250097-0b93528c311a?auto=format&fit=crop&w=400&q=80',
            'description' => '拥有 15 年科技行业管理经验，曾带领多家企业成功上市。',
            'sort_order' => 1,
            'social_links' => ['linkedin' => '#', 'twitter' => '#']
        ],
        [
            'title' => '李娜',
            'role' => '首席技术官 (CTO)',
            'image' => 'https://images.unsplash.com/photo-1573496359142-b8d87734a5a2?auto=format&fit=crop&w=400&q=80',
            'description' => '前知名互联网公司技术总监，精通分布式系统和人工智能技术。',
            'sort_order' => 2,
            'social_links' => ['linkedin' => '#', 'github' => '#']
        ],
        [
            'title' => '王强',
            'role' => '产品总监',
            'image' => 'https://images.unsplash.com/photo-1519085360753-af0119f7cbe7?auto=format&fit=crop&w=400&q=80',
            'description' => '资深产品经理，擅长用户体验设计和产品战略规划。',
            'sort_order' => 3,
            'social_links' => ['linkedin' => '#']
        ],
        [
            'title' => '陈静',
            'role' => '市场总监',
            'image' => 'https://images.unsplash.com/photo-1580489944761-15a19d654956?auto=format&fit=crop&w=400&q=80',
            'description' => '市场营销专家，成功策划多个百万级营销案例。',
            'sort_order' => 4,
            'social_links' => ['linkedin' => '#', 'twitter' => '#']
        ]
    ];

    foreach ($teamMembers as $member) {
        $posts->createPost([
            'title' => $member['title'],
            'content' => $member['description'],
            'post_type' => 'team',
            'status' => 'publish',
            'thumbnail' => $member['image'],
            'meta_description' => $member['role'],
            'custom_fields' => json_encode([
                'role' => $member['role'],
                'social_links' => $member['social_links']
            ]),
            'sort_order' => $member['sort_order']
        ]);
        echo "   ✓ 创建成员：{$member['title']} ({$member['role']})\n";
    }
    echo "   团队成员完成\n\n";

    // ==========================================
    // 5. 项目案例 (Projects)
    // ==========================================
    echo "📁  创建项目案例...\n";
    
    $projects = [
        [
            'title' => '智慧金融平台',
            'client' => '某大型银行',
            'image' => 'https://images.unsplash.com/photo-1551288049-bebda4e38f71?auto=format&fit=crop&w=800&q=80',
            'description' => '为某大型银行打造的智能化金融服务平台，集成 AI 风控、智能客服等功能。',
            'category' => '金融',
            'project_url' => '#',
            'sort_order' => 1
        ],
        [
            'title' => '医疗健康管理系统',
            'client' => '某三甲医院',
            'image' => 'https://images.unsplash.com/photo-1576091160399-112ba8d25d1d?auto=format&fit=crop&w=800&q=80',
            'description' => '医院全流程数字化管理系统，涵盖挂号、诊疗、药房等核心业务。',
            'category' => '医疗',
            'project_url' => '#',
            'sort_order' => 2
        ],
        [
            'title' => '电商供应链平台',
            'client' => '某知名电商',
            'image' => 'https://images.unsplash.com/photo-1586528116311-ad8dd3c8310d?auto=format&fit=crop&w=800&q=80',
            'description' => '大型电商平台供应链管理系统，实现仓储、物流、配送全流程可视化。',
            'category' => '电商',
            'project_url' => '#',
            'sort_order' => 3
        ],
        [
            'title' => '智慧教育云平台',
            'client' => '某省教育厅',
            'image' => 'https://images.unsplash.com/photo-1501504905252-473c47e087f8?auto=format&fit=crop&w=800&q=80',
            'description' => '省级教育资源共享平台，服务全省 1000+ 学校，50 万 + 师生。',
            'category' => '教育',
            'project_url' => '#',
            'sort_order' => 4
        ],
        [
            'title' => '智能制造 MES 系统',
            'client' => '某汽车制造商',
            'image' => 'https://images.unsplash.com/photo-1581091226825-a6a2a5aee158?auto=format&fit=crop&w=800&q=80',
            'description' => '汽车制造执行系统，实现生产计划、质量控制、设备管理等一体化。',
            'category' => '制造',
            'project_url' => '#',
            'sort_order' => 5
        ],
        [
            'title' => '新零售门店系统',
            'client' => '某连锁超市',
            'image' => 'https://images.unsplash.com/photo-1578916171728-46686eac8d58?auto=format&fit=crop&w=800&q=80',
            'description' => '线上线下融合的新零售解决方案，支持自助结账、智能推荐等功能。',
            'category' => '零售',
            'project_url' => '#',
            'sort_order' => 6
        ]
    ];

    foreach ($projects as $project) {
        $posts->createPost([
            'title' => $project['title'],
            'content' => $project['description'],
            'post_type' => 'project',
            'status' => 'publish',
            'thumbnail' => $project['image'],
            'meta_description' => "客户：{$project['client']} | 分类：{$project['category']}",
            'custom_fields' => json_encode([
                'client' => $project['client'],
                'category' => $project['category'],
                'project_url' => $project['project_url']
            ]),
            'sort_order' => $project['sort_order']
        ]);
        echo "   ✓ 创建项目：{$project['title']} ({$project['category']})\n";
    }
    echo "   项目案例完成\n\n";

    // ==========================================
    // 6. 导航菜单 (Menus)
    // ==========================================
    echo "📋  创建导航菜单...\n";
    
    // 创建主菜单
    $primaryMenuId = $menu->createMenu('Primary Menu', 'primary');
    
    $menuItems = [
        ['title' => '首页', 'url' => '/', 'parent_id' => 0, 'order' => 1],
        ['title' => '关于我们', 'url' => '/page/about', 'parent_id' => 0, 'order' => 2],
        ['title' => '服务项目', 'url' => '/services', 'parent_id' => 0, 'order' => 3],
        ['title' => '项目案例', 'url' => '/projects', 'parent_id' => 0, 'order' => 4],
        ['title' => '团队成员', 'url' => '/team', 'parent_id' => 0, 'order' => 5],
        ['title' => '新闻动态', 'url' => '/blog', 'parent_id' => 0, 'order' => 6],
        ['title' => '联系我们', 'url' => '/#contact', 'parent_id' => 0, 'order' => 7],
    ];

    foreach ($menuItems as $item) {
        $menu->addMenuItem($primaryMenuId, $item['title'], $item['url'], $item['parent_id'], $item['order']);
        echo "   ✓ 添加菜单项：{$item['title']}\n";
    }
    echo "   导航菜单完成\n\n";

    // ==========================================
    // 7. 博客文章 (Posts)
    // ==========================================
    echo "📝  创建博客文章...\n";
    
    $blogPosts = [
        [
            'title' => '数字化转型的五大关键策略',
            'content' => '<p>在当今快速变化的商业环境中，数字化转型已成为企业保持竞争力的必由之路。然而，许多企业在转型过程中遇到了各种挑战。</p><h3>1. 明确转型目标</h3><p>数字化转型不仅仅是技术的升级，更是商业模式和组织文化的全面变革。企业需要明确转型的具体目标和预期成果。</p><h3>2. 选择合适的技术伙伴</h3><p>找到经验丰富、理解行业的技术合作伙伴，可以大大加速转型进程，降低实施风险。</p><h3>3. 重视人才培养</h3><p>数字化人才是转型成功的核心。企业需要投入资源培养内部团队，同时引进外部专业人才。</p><h3>4. 循序渐进实施</h3><p>采用敏捷方法，从小规模试点开始，逐步扩大范围，可以有效控制风险并及时调整策略。</p><h3>5. 持续优化迭代</h3><p>数字化转型是一个持续的过程，需要建立长效机制，不断优化和改进。</p>',
            'thumbnail' => 'https://images.unsplash.com/photo-1460925895917-afdab827c52f?auto=format&fit=crop&w=800&q=80',
            'author' => '张伟',
            'sort_order' => 1
        ],
        [
            'title' => '人工智能在企业中的应用场景',
            'content' => '<p>人工智能技术正在深刻改变着企业的运营方式和商业模式。从客户服务到生产制造，AI 的应用场景越来越广泛。</p><h3>智能客服</h3><p>通过自然语言处理技术，AI 客服可以 24 小时不间断地回答客户问题，大幅提升服务效率。</p><h3>预测性维护</h3><p>在制造业中，AI 可以通过分析设备数据预测故障，提前安排维护，减少停机时间。</p><h3>智能推荐</h3><p>电商平台利用 AI 算法分析用户行为，提供个性化商品推荐，显著提升转化率。</p><h3>风险控制</h3><p>金融机构运用 AI 进行信用评估和欺诈检测，有效降低经营风险。</p>',
            'thumbnail' => 'https://images.unsplash.com/photo-1677442136019-21780ecad995?auto=format&fit=crop&w=800&q=80',
            'author' => '李娜',
            'sort_order' => 2
        ],
        [
            'title' => '云计算如何助力企业降本增效',
            'content' => '<p>云计算已经成为企业 IT 基础设施的主流选择。它不仅能降低硬件投资成本，还能提升业务灵活性和可扩展性。</p><h3>成本优势</h3><p>按需付费的模式让企业无需大量前期投入，只需为实际使用的资源付费。</p><h3>弹性扩展</h3><p>业务高峰期可快速扩容，低谷期自动缩容，避免资源浪费。</p><h3>全球部署</h3><p>借助云服务商的全球节点，企业可以快速拓展国际市场。</p><h3>安全保障</h3><p>主流云提供商提供企业级的安全防护，比自建数据中心更加可靠。</p>',
            'thumbnail' => 'https://images.unsplash.com/photo-1451187580459-43490279c0fa?auto=format&fit=crop&w=800&q=80',
            'author' => '王强',
            'sort_order' => 3
        ],
        [
            'title' => '数据安全：企业不可忽视的生命线',
            'content' => '<p>随着数字化程度加深，数据安全已成为企业生存发展的生命线。一次严重的数据泄露可能导致巨额损失甚至企业倒闭。</p><h3>建立安全体系</h3><p>构建多层次的安全防护体系，包括网络安全、应用安全、数据安全等。</p><h3>员工安全意识</h3><p>定期开展安全培训，提高全员安全意识，防范社会工程学攻击。</p><h3>应急响应机制</h3><p>建立完善的安全事件应急响应流程，确保在发生问题时能快速处置。</p><h3>合规要求</h3><p>严格遵守《网络安全法》《数据安全法》等法律法规，做好数据分类分级保护。</p>',
            'thumbnail' => 'https://images.unsplash.com/photo-1555949963-ff9fe0c870eb?auto=format&fit=crop&w=800&q=80',
            'author' => '陈静',
            'sort_order' => 4
        ],
        [
            'title' => '2024 年科技趋势展望',
            'content' => '<p>站在 2024 年的起点，让我们展望一下今年的科技发展趋势。</p><h3>生成式 AI 爆发</h3><p>以大语言模型为代表的生成式 AI 将在更多领域落地应用，重塑内容创作、代码开发等工作方式。</p><h3>边缘计算普及</h3><p>随着 IoT 设备增多，边缘计算将成为处理实时数据的关键技术。</p><h3>可持续发展技术</h3><p>绿色计算、碳中和相关技术将受到更多关注，帮助企业实现可持续发展目标。</p><h3>元宇宙演进</h3><p>虽然热度有所降温，但元宇宙相关技术仍在稳步发展，将在工业、教育等领域找到实用场景。</p>',
            'thumbnail' => 'https://images.unsplash.com/photo-1519389950473-47ba0277781c?auto=format&fit=crop&w=800&q=80',
            'author' => '张伟',
            'sort_order' => 5
        ]
    ];

    foreach ($blogPosts as $post) {
        $posts->createPost([
            'title' => $post['title'],
            'content' => $post['content'],
            'post_type' => 'post',
            'status' => 'publish',
            'thumbnail' => $post['thumbnail'],
            'meta_description' => mb_substr(strip_tags($post['content']), 0, 150),
            'custom_fields' => json_encode(['author' => $post['author']]),
            'sort_order' => $post['sort_order']
        ]);
        echo "   ✓ 创建文章：{$post['title']}\n";
    }
    echo "   博客文章完成\n\n";

    // 提交事务
    $db->commit();
    echo "✅ 事务提交成功\n\n";

    echo "============================================\n";
    echo "🎉 测试数据填充完成！\n";
    echo "============================================\n";
    echo "已创建:\n";
    echo "  - 全局设置：15+ 项\n";
    echo "  - 服务项目：6 个\n";
    echo "  - 团队成员：4 人\n";
    echo "  - 项目案例：6 个\n";
    echo "  - 导航菜单：7 项\n";
    echo "  - 博客文章：5 篇\n";
    echo "\n";
    echo "下一步:\n";
    echo "  1. 访问网站首页查看效果\n";
    echo "  2. 登录后台 (/admin/) 查看和管理数据\n";
    echo "  3. **立即删除 seed_data.php 文件**\n";
    echo "============================================\n";

} catch (Exception $e) {
    // 回滚事务
    if ($db->inTransaction()) {
        $db->rollBack();
    }
    echo "❌ 错误：" . $e->getMessage() . "\n";
    echo "堆栈跟踪:\n" . $e->getTraceAsString() . "\n";
}

echo "</pre>";
echo "<p><strong>⚠️ 重要提醒：请立即删除 seed_data.php 文件以确保网站安全！</strong></p>";
echo "<p><a href='/' style='padding:10px 20px;background:#007bff;color:white;text-decoration:none;border-radius:5px;'>返回首页</a> ";
echo "<a href='/admin/' style='padding:10px 20px;background:#28a745;color:white;text-decoration:none;border-radius:5px;margin-left:10px;'>进入后台</a></p>";
