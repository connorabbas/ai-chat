declare namespace App {
namespace Data {
export type ChatMessageData = import("ai").UIMessage;
export type ChatMessagePartData = import("ai").UIMessage["parts"][number];
export type ChatToolApprovalData = { id: string, approved: boolean };
export type ConversationData = {
id: string,
title: string,
};
export type ErrorToastResponseData = {
status: number,
errorSummary: string,
errorDetail: string,
errorIcon: string,
};
export type UserData = {
id: number,
name: string,
email: string,
emailVerifiedAt: string | null,
createdAt: string,
updatedAt: string,
};
}
}
