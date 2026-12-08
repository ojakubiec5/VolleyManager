<?php
/** @var array<int, array<string, mixed>> $clubs */
?>
<section class="card">
    <div class="card-header">
        <h1>Tabela Rozgrywek PlusLigi</h1>
        <p class="subtitle">Aktualne zestawienie drużyn z bazy danych PostgreSQL</p>
    </div>

    <div class="table-responsive">
        <table class="data-table">
            <thead>
                <tr>
                    <th scope="col">#</th>
                    <th scope="col">Klub</th>
                    <th scope="col">Budżet</th>
                    <th scope="col">Sety (W:P)</th>
                    <th scope="col">Punkty</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($clubs)): ?>
                    <tr>
                        <td colspan="5">Brak drużyn w bazie danych.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($clubs as $index => $club): ?>
                        <tr>
                            <td><strong><?= $index + 1 ?></strong></td>
                            <td>
                                <a href="/clubs/<?= (int) $club['id'] ?>">
                                    <?= htmlspecialchars((string) $club['name'], ENT_QUOTES, 'UTF-8') ?>
                                </a>
                            </td>
                            <td><?= number_format((int) $club['budget'], 0, ',', ' ') ?> PLN</td>
                            <td><?= (int) $club['sets_won'] ?> : <?= (int) $club['sets_lost'] ?></td>
                            <td><span class="badge-points"><?= (int) $club['points'] ?></span></td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</section>