<?php

namespace App\Http\Requests;

/**
 * 募集の更新
 * ルール・項目名・authorize() は作成のときと同じなので、StoreRecruitmentRequest を引き継ぐ
 * （同じルールを2か所に書くと、片方だけ直し忘れることがあるため）
 * 「自分の募集か」は、コントローラーで Policy を使って確かめる
 */
class UpdateRecruitmentRequest extends StoreRecruitmentRequest
{
}
