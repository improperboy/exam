<aside class="w-64 bg-indigo-900 text-white">
    <div class="p-6">
        <h2 class="text-2xl font-bold">JEE CBT Admin</h2>
    </div>
    
    <nav class="mt-6">
        <?php
        $current_page = basename($_SERVER['PHP_SELF']);
        $menu_items = [
            'index.php' => ['icon' => '📊', 'label' => 'Dashboard'],
            'manage-tests.php' => ['icon' => '📝', 'label' => 'Manage Tests'],
            'import-questions.php' => ['icon' => '📤', 'label' => 'Import Questions'],
            'results.php' => ['icon' => '📈', 'label' => 'View Results'],
        ];
        
        foreach ($menu_items as $page => $item):
            $active = $current_page === $page ? 'bg-indigo-800 border-l-4 border-white' : '';
        ?>
            <a href="<?= $page ?>" class="flex items-center px-6 py-3 hover:bg-indigo-800 transition <?= $active ?>">
                <span class="text-2xl mr-3"><?= $item['icon'] ?></span>
                <span><?= $item['label'] ?></span>
            </a>
        <?php endforeach; ?>
    </nav>
</aside>
