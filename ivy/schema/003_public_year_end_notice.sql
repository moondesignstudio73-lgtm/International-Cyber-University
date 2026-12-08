-- One operator-requested public event notice. Safe to apply again; existing edits and visibility are preserved.
INSERT INTO community_posts(id,type,status,title,body,nickname,contact,media_key,pinned,created_at)
VALUES (
    'e07ba2d8-6a74-41db-bf0a-202612190026',
    'notice','approved','[참가 모집] 2026 우리들의 송년의 밤',
    '안녕하세요, 국제사이버대학교 사회복지학과 학우 여러분!

한 해를 마무리하며 재학생, 동문 선배님, 교수님이 함께하는 ‘우리들의 송년의 밤’을 준비했습니다. 한자리에 모여 식사하고 올해의 이야기를 나눠요.

일시: 2026년 12월 19일(토) 오후 4시
장소: 명가정 한우마을 (경기 수원시 권선구 금호로 163, 1층)
회비: 1인 30,000원
참석 신청: 학과 단체 채팅방에 참석 여부 투표가 열리면 참여 여부를 남겨 주세요.
문의: 아래 카카오톡 1:1 문의를 이용해 주세요.

연말에 반가운 얼굴들 뵐 수 있으면 좋겠습니다. 많은 관심과 참여 부탁드려요!',
    '운영진','','',1,'2026-12-08T11:04:00.000Z'
)
ON DUPLICATE KEY UPDATE id=VALUES(id);
