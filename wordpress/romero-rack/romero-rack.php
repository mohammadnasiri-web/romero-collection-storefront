<?php
/**
 * Plugin Name: Romero 3D Style Rack
 * Description: Editable 3D fashion rack widget for Elementor.
 * Version: 1.0.0
 * Requires Plugins: elementor
 * Text Domain: romero-rack
 */
if (!defined('ABSPATH')) { exit; }

add_action('wp_enqueue_scripts', function () {
    $base = plugin_dir_url(__FILE__) . 'assets/';
    wp_register_style('romero-rack', $base . 'rack.css', [], '1.0.0');
    wp_register_script('romero-rack', $base . 'rack.js', [], '1.0.0', true);
});
add_action('elementor/widgets/register', function ($manager) {
    if (!class_exists('\Elementor\Widget_Base')) { return; }
    class Romero_Style_Rack_Widget extends \Elementor\Widget_Base {
        public function get_name() { return 'romero_rack'; }
        public function get_title() { return esc_html__('رگال سه‌بعدی رومرو', 'romero-rack'); }
        public function get_icon() { return 'eicon-carousel'; }
        public function get_categories() { return ['general']; }
        public function get_style_depends() { return ['romero-rack']; }
        public function get_script_depends() { return ['romero-rack']; }
        protected function register_controls() {
            $this->start_controls_section('rack_content', ['label' => esc_html__('محتوا', 'romero-rack')]);
            $this->add_control('eyebrow', [
                'label' => esc_html__('برچسب بالای تیتر', 'romero-rack'),
                'type' => \Elementor\Controls_Manager::TEXT,
                'default' => 'ROMERO STYLE RACK'
            ]);
            $this->add_control('heading', [
                'label' => esc_html__('تیتر', 'romero-rack'),
                'type' => \Elementor\Controls_Manager::TEXT,
                'default' => 'استایل‌ها را بچرخان'
            ]);
            $this->add_control('intro', [
                'label' => esc_html__('توضیح کوتاه', 'romero-rack'),
                'type' => \Elementor\Controls_Manager::TEXTAREA,
                'default' => 'کالکشن را ورق بزن و استایل خودت را پیدا کن.'
            ]);
            $repeater = new \Elementor\Repeater();
            $repeater->add_control('image', [
                'label' => esc_html__('عکس لباس یا استایل', 'romero-rack'),
                'type' => \Elementor\Controls_Manager::MEDIA
            ]);
            $repeater->add_control('label', [
                'label' => esc_html__('برچسب کوچک', 'romero-rack'),
                'type' => \Elementor\Controls_Manager::TEXT,
                'default' => 'ROMERO EDIT'
            ]);
            $repeater->add_control('title', [
                'label' => esc_html__('عنوان استایل', 'romero-rack'),
                'type' => \Elementor\Controls_Manager::TEXT,
                'default' => 'استایل زنانه'
            ]);
            $repeater->add_control('link', [
                'label' => esc_html__('لینک دسته یا محصول', 'romero-rack'),
                'type' => \Elementor\Controls_Manager::URL,
                'placeholder' => 'https://example.com/category/',
                'options' => ['url', 'is_external', 'nofollow']
            ]);
            $this->add_control('slides', [
                'label' => esc_html__('استایل‌ها', 'romero-rack'),
                'type' => \Elementor\Controls_Manager::REPEATER,
                'fields' => $repeater->get_controls(),
                'title_field' => '{{{ title }}}',
                'default' => [
                    ['label' => 'WINTER EDIT', 'title' => 'ست‌های زمستانی', 'image' => ['url' => 'https://images.unsplash.com/photo-1539533018447-63fcce2678e3?auto=format&fit=crop&w=900&q=82']],
                    ['label' => 'STREET EDIT', 'title' => 'استایل خیابانی', 'image' => ['url' => 'https://images.unsplash.com/photo-1539109136881-3be0616acf4b?auto=format&fit=crop&w=900&q=82']],
                    ['label' => 'DAILY EDIT', 'title' => 'کژوال روزمره', 'image' => ['url' => 'https://images.unsplash.com/photo-1544441893-675973e31985?auto=format&fit=crop&w=900&q=82']]
                ]
            ]);
            $this->end_controls_section();
        }
        protected function render() {
            $settings = $this->get_settings_for_display();
            $slides = !empty($settings['slides']) && is_array($settings['slides']) ? $settings['slides'] : [];
            if (count($slides) < 2) { return; }
            $total = count($slides);
            ?>
            <section class="romero-rack" data-start="0" aria-label="<?php echo esc_attr__('اسلایدر سه‌بعدی کالکشن رومرو', 'romero-rack'); ?>" aria-roledescription="<?php echo esc_attr__('اسلایدر', 'romero-rack'); ?>">
                <div class="rack-heading">
                    <div>
                        <span class="rack-kicker"><?php echo esc_html($settings['eyebrow'] ?? ''); ?></span>
                        <h2><?php echo esc_html($settings['heading'] ?? ''); ?></h2>
                        <p><?php echo esc_html($settings['intro'] ?? ''); ?></p>
                    </div>
                    <div class="rack-controls">
                        <button class="rack-arrow" type="button" data-rack-prev aria-label="<?php echo esc_attr__('استایل قبلی', 'romero-rack'); ?>">‹</button>
                        <button class="rack-arrow" type="button" data-rack-next aria-label="<?php echo esc_attr__('استایل بعدی', 'romero-rack'); ?>">›</button>
                    </div>
                </div>
                <div class="rack-stage" tabindex="0" aria-label="<?php echo esc_attr__('با کشیدن یا کلیدهای جهت‌نما استایل‌ها را جابه‌جا کنید', 'romero-rack'); ?>">
                    <?php foreach ($slides as $index => $slide):
                        $image = $slide['image']['url'] ?? '';
                        $title = $slide['title'] ?? '';
                        $link = $slide['link']['url'] ?? '';
                        $href = $link ? esc_url($link) : esc_url(home_url('/'));
                        $target = !empty($slide['link']['is_external']) ? ' target="_blank"' : '';
                        $rel = (!empty($slide['link']['is_external']) || !empty($slide['link']['nofollow'])) ? ' rel="' . esc_attr(trim((!empty($slide['link']['is_external']) ? 'noopener noreferrer ' : '') . (!empty($slide['link']['nofollow']) ? 'nofollow' : ''))) . '"' : '';
                        ?>
                        <article class="rack-card" data-visible="false" data-active="false">
                            <a href="<?php echo $href; ?>"<?php echo $target . $rel; ?> aria-label="<?php echo esc_attr(sprintf(__('دیدن %s', 'romero-rack'), $title)); ?>">
                                <?php if ($image): ?><img src="<?php echo esc_url($image); ?>" alt="<?php echo esc_attr($title); ?>" loading="<?php echo $index === 0 ? 'eager' : 'lazy'; ?>" draggable="false"><?php endif; ?>
                                <span class="rack-card-copy"><small><?php echo esc_html($slide['label'] ?? ''); ?></small><strong><?php echo esc_html($title); ?></strong><em><?php echo esc_html__('دیدن کالکشن', 'romero-rack'); ?></em></span>
                            </a>
                        </article>
                    <?php endforeach; ?>
                </div>
                <div class="rack-position" role="group" aria-label="<?php echo esc_attr__('انتخاب استایل', 'romero-rack'); ?>">
                    <?php for ($i=0; $i<$total; $i++): ?><button type="button" class="rack-dot" aria-label="<?php echo esc_attr(sprintf(__('نمایش استایل %1$d از %2$d', 'romero-rack'), $i+1, $total)); ?>"></button><?php endfor; ?>
                </div>
                <p class="rack-sr" role="status" aria-live="polite"></p>
            </section>
            <?php
        }
    }
    $manager->register(new \Romero_Style_Rack_Widget());
});
