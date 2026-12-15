<?php

$navigation = [

    [
        'label' => 'workspace',
        'items' => [
            [
                'page' => 'index',
                'label' => 'dashboard',
                'icon' => 'layout-dashboard'
            ]
        ]
    ],

    [
        'label' => 'management',
        'items' => [
            [
                'page' => 'facilities',
                'label' => 'facilities',
                'icon' => 'building-2'
            ],
            [
                'page' => 'users',
                'label' => 'users',
                'icon' => 'users-round'
            ],
            [
                'page' => '../navigation-update/admin/route-editor',
                'label' => 'road',
                'icon' => 'route'
            ]
        ]
    ],

    [
        'label' => 'insights',
        'items' => [
            [
                'page' => 'analytics',
                'label' => 'analytics',
                'icon' => 'chart-no-axes-combined'
            ],
            [
                'page' => 'reports',
                'label' => 'reports',
                'icon' => 'file-chart-column'
            ]
        ]
    ],

    [
        'label' => 'system',
        'items' => [
            [
                'page' => 'activity-logs',
                'label' => 'activity_logs',
                'icon' => 'history'
            ],
            [
                'page' => 'settings',
                'label' => 'settings',
                'icon' => 'settings'
            ],
            [
                'page' => 'profile',
                'label' => 'profile',
                'icon' => 'circle-user-round'
            ]
        ]
    ]

];

?>

<aside
    id="admin-sidebar"
    class="admin-sidebar"
    aria-label="<?= e($language === 'ms' ? 'Navigasi pentadbir' : 'Admin navigation') ?>"
>

    <!-- Branding -->
    <div class="admin-brand">

        <div class="admin-brand-icon">
            <i data-lucide="map-pinned"></i>
        </div>

        <div class="admin-brand-text">
            <h2><?= e(APP_NAME) ?></h2>
            <p><?= e(at('admin_console')) ?></p>
        </div>

    </div>

    <!-- Navigation -->
    <nav class="admin-navigation">

        <?php foreach ($navigation as $group): ?>

            <div class="admin-nav-group">

                <p class="admin-nav-label">
                    <?= e(at($group['label'])) ?>
                </p>

                <?php foreach ($group['items'] as $item): ?>

                    <?php
                    $active = adminIsActive($item['page']);

                    $class = 'admin-nav-link';

                    if ($active) {
                        $class .= ' active';
                    }
                    ?>

                    <a
                        href="<?= e(adminUrl(
                            $item['page'] . '.php'
                        )) ?>"
                        class="<?= e($class) ?>"
                        title="<?= e(at($item['label'])) ?>"
                        <?= $active
                            ? 'aria-current="page"'
                            : '' ?>
                    >

                        <i data-lucide="<?=
                            e($item['icon'])
                        ?>"></i>

                        <span class="admin-nav-text">
                            <?= e(at($item['label'])) ?>
                        </span>

                    </a>

                <?php endforeach; ?>

            </div>

        <?php endforeach; ?>

    </nav>

    <!-- Sidebar bottom -->
    <div class="admin-sidebar-bottom">

        <a
            href="<?= e($baseUrl) ?>"
            class="admin-nav-link"
            title="<?= e(at('view_website')) ?>"
        >

            <i data-lucide="arrow-up-right"></i>

            <span class="admin-nav-text">
                <?= e(at('view_website')) ?>
            </span>

        </a>

        <div class="admin-sidebar-version">
            <?= e(APP_NAME) ?> · v1.0.0
        </div>

    </div>

</aside>

<div
    id="admin-sidebar-overlay"
    class="admin-sidebar-overlay"
    aria-hidden="true"
></div>