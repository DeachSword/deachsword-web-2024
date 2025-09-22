<?php

namespace App\Libraries;

interface Commentable
{

    public function comments();

    public function commentableTitle();

    public function url();
}
