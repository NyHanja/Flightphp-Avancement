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

        $model = new AuditModel(Flight::db());
        $result = $model->search($q);

        Flight::render('admin/journal', [
            'q'       => $q,
            'logs'    => $result['rows'],
            'total'   => $result['total'],
            'actions' => $model->distinctActions(),
            'users'   => $model->listUsers(),
        ], 'content');
        Flight::render('layout', ['title' => 'Journal des actions']);
    }
}