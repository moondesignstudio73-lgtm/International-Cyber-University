# Ivyro university26: 수동 코드 배포

이 작업은 승인된 제작 소스만 반영합니다. 첫 실행은 GitHub → Actions → **Ivyro · university26** → Run workflow → **verify**. 이 모드는 서버에 연결하지 않고 임시 코드 패키지, PHP/JS 문법과 실패 시 복구 동작을 확인합니다. **verify 성공은 배포가 아닙니다.**

## 최초 준비 (호스팅·저장소 관리자)

1. 아이비호스팅 관리 화면에서 계정이 **university26**인지, 해당 SFTP 호스트·포트·정확한 문서 루트와 HTTPS 주소가 맞는지 확인합니다. 이 작업은 그 계정과 `https://university26.ivyro.net`만 대상으로 합니다.
2. 계정에 공개키 인증으로 SFTP 접속할 수 있는지 먼저 확인합니다. 호스팅 상품별 공개키 등록 지원은 검증되지 않았습니다. 이 작업은 **전용 공개키 인증만** 지원하며 비밀번호/FTPS 대체는 포함하지 않습니다.
3. 서버에서 이 사이트만 쓰는 별도 MariaDB와 기존 설치 안내의 스키마를 준비합니다. `config.private.php`와 업로드 저장소는 문서 루트 밖에 설치합니다. 별도 승인된 공개 포스터를 문서 루트의 `poster.webp`에 직접 설치합니다. 임원 이름은 서버의 비공개 설정으로만 관리합니다.
4. 웹루트의 **상위 디렉터리**에 작은 파일 `.icu26-deployment-target`을 만들고 첫 줄에 `university26`, 둘째 줄에 SFTP로 `pwd`에서 확인한 문서 루트 절대경로를 기록합니다. 마지막 줄바꿈도 포함합니다. 예: `university26\n/www\n`. 실제 경로는 호스팅 화면과 SFTP에서 확인한 값만 사용합니다.
5. GitHub Settings → Environments에서 `ivyro-university26-production`에 아래 항목을 설정합니다. 이 환경에는 **main 전용 배포 브랜치와 승인 리뷰어**를 설정하고, 그 승인 절차가 동작하는지 확인합니다. 계정 보호를 위해 값은 채팅, 저장소 파일, 작업 로그에 입력하지 않습니다.

| 종류 | 이름 | 값 |
|---|---|---|
| Secret | `IVYRO_SFTP_KEY` | 이 계정 전용 배포 키의 개인키. 비밀번호/범용 키 대신 사용 |
| Secret | `IVYRO_SFTP_KNOWN_HOSTS` | 호스팅 담당자가 독립 경로로 확인한 정확한 호스트 키 한 줄(비표준 포트는 `[host]:port`) |
| Variable | `IVYRO_SFTP_HOST` | 관리 화면에서 확인한 호스트명 |
| Variable | `IVYRO_SFTP_PORT` | 해당 SFTP 포트. 미설정 시 22 |
| Variable | `IVYRO_WEBROOT` | 위에서 확인한 문서 루트 절대경로 |
| Variable | `IVYRO_DB_READY` | 전용 DB, 비공개 설정, 스키마를 직접 확인한 뒤에만 `university26-dedicated-schema-ready` |

호스트 키를 첫 연결에서 새로 받아 자동 신뢰하지 않습니다. 호스트 키, 키 인증, 서버 내 경로, 스키마 중 하나라도 확인할 수 없으면 배포하지 않습니다.

## 실행 및 복구

같은 작업에서 **deploy** 선택 → `confirm_target`에 `university26` → `confirmed_webroot`에 확인한 절대경로 → 환경 승인. 작업 중 수동 SFTP 수정과 다른 배포는 중지합니다. 설정, SQL·DB, 실제 포스터, 임원 명단, 신청 응답, 활동사진은 이 작업의 전송 대상이 아닙니다. 새 소스는 문서 루트 밖에 먼저 준비되며, 기존 대상 파일은 이전본 디렉터리로 이동해 보존하고 SFTP 공개 코드는 해당 경로에만 반영합니다. 런타임 호스팅의 PHP 판정·로컬 권한·동일 파일시스템 SFTP rename 지원도 점검 대상입니다.

실제 HTTPS 홈·지원·회원가입·관리자 로그인 화면과 공개 API 및 서버에 별도로 둔 포스터가 응답해야 성공 처리합니다. 읽기 전용 확인으로 신청/회원/관리 권한이나 DB 쓰기는 검증하지 않습니다. 실패 시 확인 가능한 기존 코드만 복구하고, 결과가 불확실하면 중단합니다. 작업 로그에 표시된 문서 루트 밖의 `.icu26-deployment-…` 디렉터리에 `previous/`(이전본), `staged/`(대기중 파일), `quarantine/`(실패한 새 코드)가 남습니다. 자동으로 지우지 않습니다. 운영자가 복구 완료를 확인한 뒤에만 재실행합니다.
