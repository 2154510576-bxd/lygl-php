<?php
namespace Think;

class Session {

    public function start() {
        if (!session_id()) {
            session_start();
        }
    }
}
