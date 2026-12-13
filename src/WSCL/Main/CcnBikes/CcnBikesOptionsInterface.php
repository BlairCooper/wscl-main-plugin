<?php
declare(strict_types=1);
namespace WSCL\Main\CcnBikes;


interface CcnBikesOptionsInterface
{
    public function getCcnRestApiUrl(): ?string;
    public function getCcnUsername(): ?string;
    public function getCcnPassword(): ?string;
    public function getCcnMfaSubjectPattern(): ?string;
    public function getCcnReportSubjectPattern(): ?string;
}
