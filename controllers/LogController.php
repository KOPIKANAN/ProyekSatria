<?php
class LogController extends BaseController {
    public function index() {
        $model = new Log($this->pdo);
        $logs = $model->recentExcept(['contact_message'], 200);
        return $this->render('logs/index', ['logs' => $logs]);
    }
    public function inbox() {
        $model = new Log($this->pdo);
        $messages = $model->recentByActions(['contact_message'], 200);
        return $this->render('logs/inbox', ['messages' => $messages]);
    }
}
