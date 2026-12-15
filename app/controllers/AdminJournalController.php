<?php

declare(strict_types=1);

final class AdminJournalController
{
    public static function index(): void
    {
        Auth::requireRole(['admin']);

        $q = new ListQuery(
            [
                'date'     => 'a.created_at',
                'action'   => 'a.action',
                'entity'   => 'a.entity',
                'user_id'  => 'a.user_id',
            ],
            'date',
            ['action', 'user_id', 'date']
        );

        if (!isset(Flight::request()->query->getData()['dir'])) {
            $q->dir = 'desc';
        }

        $repo = new AuditRepository(Flight::db());
        $result = $repo->search($q);

        Flight::render('admin/journal', [
            'q'       => $q,
            'logs'    => $result['rows'],
            'total'   => $result['total'],
            'actions' => $repo->distinctActions(),
            'users'   => $repo->listUsers(),
        ], 'content');
        Flight::render('layout', ['title' => 'Journal des actions']);
    }
}